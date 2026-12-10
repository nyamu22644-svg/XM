<?php

namespace App\Http\Controllers\Frontend;

use App\Enums\ForexAccountStatus;
use App\Enums\TxnStatus;
use App\Enums\TxnTargetType;
use App\Enums\TxnType;
use App\Http\Controllers\Controller;
use App\Models\ForexAccount;
use App\Models\Transaction;
use App\Services\PayHeroStkClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Txn;

class MpesaDepositController extends Controller
{
    public function create(Request $request)
    {
        $accounts = $this->accountsFor($request);
        $selectedAccount = $accounts->firstWhere('id', (int) $request->query('account')) ?: $accounts->first();
        $limits = $this->limitsFor($selectedAccount);

        return view('customer_portal.user.mpesa-deposit', [
            'accounts' => $accounts,
            'selectedAccount' => $selectedAccount,
            'isAvailable' => app(PayHeroStkClient::class)->isConfigured() && config('services.payhero.credit_rate') > 0,
            'minimumAmount' => $limits['minimum'],
            'maximumAmount' => $limits['maximum'],
            'phone' => (string) ($request->user()->phone ?? $request->user()->mobile ?? ''),
        ]);
    }

    public function initiate(Request $request, PayHeroStkClient $client): JsonResponse
    {
        abort_unless($client->isConfigured() && config('services.payhero.credit_rate') > 0, 503, __('M-Pesa deposits are temporarily unavailable.'));

        $validated = $request->validate([
            'account' => ['required', 'integer'],
            'amount' => ['required', 'integer'],
            // Kenya mobile allocations include both 07xx and the newer 01xx range.
            'phone' => ['required', 'regex:/^(?:\\+254|254|0)(?:1|7)\\d{8}$/'],
        ]);

        $account = $this->accountsFor($request)->firstWhere('id', (int) $validated['account']);
        abort_unless($account, 422, __('Select an active trading account.'));

        $limits = $this->limitsFor($account);
        validator($validated, [
            'amount' => ['required', 'integer', 'min:'.$limits['minimum'], 'max:'.$limits['maximum']],
        ])->validate();

        $chargeAmount = (int) round((float) $validated['amount']);
        $creditAmount = round($chargeAmount / (float) config('services.payhero.credit_rate'), 2);

        $phone = $this->normalisePhone($validated['phone']);
        $transaction = Txn::new(
            $creditAmount,
            0,
            $creditAmount,
            'M-Pesa',
            __('M-Pesa deposit to :account', ['account' => $account->account_name ?: $account->login]),
            TxnType::Deposit,
            TxnStatus::Pending,
            'KES',
            $chargeAmount,
            $request->user()->id,
            null,
            'User',
            ['payment_method' => 'M-Pesa', 'phone' => $phone, 'charged_amount' => $chargeAmount],
            'Awaiting M-Pesa confirmation',
            $account->login,
            TxnTargetType::ForexDeposit->value,
        );

        DB::table('mpesa_stk_requests')->insert([
            'transaction_id' => $transaction->id,
            'user_id' => $request->user()->id,
            'forex_account_id' => $account->id,
            'external_reference' => $transaction->tnx,
            'phone' => $phone,
            'amount' => $chargeAmount,
            'credit_amount' => $creditAmount,
            'status' => 'initiating',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $response = $client->initiate(
                $chargeAmount,
                $phone,
                $transaction->tnx,
                trim($request->user()->first_name . ' ' . $request->user()->last_name) ?: $request->user()->email,
                route('ipn.mpesa.callback', ['token' => config('services.payhero.callback_token')]),
            );
        } catch (\Throwable $exception) {
            DB::table('mpesa_stk_requests')->where('transaction_id', $transaction->id)->update([
                'status' => 'failed', 'updated_at' => now(),
            ]);
            $transaction->update(['status' => TxnStatus::Failed, 'approval_cause' => $exception->getMessage()]);
            Log::warning('M-Pesa STK initiation failed', ['transaction' => $transaction->tnx, 'error' => $exception->getMessage()]);

            return response()->json(['message' => __('We could not send the M-Pesa prompt. Please try again.')], 422);
        }

        DB::table('mpesa_stk_requests')->where('transaction_id', $transaction->id)->update([
            'provider_reference' => $response['reference'] ?? null,
            'checkout_request_id' => $response['CheckoutRequestID'] ?? null,
            'status' => strtolower((string) ($response['status'] ?? 'queued')),
            'response_payload' => json_encode($response),
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => __('Check your phone and enter your M-Pesa PIN to complete the deposit.'),
            'reference' => $transaction->tnx,
            'status_url' => route('user.deposit.mpesa.status', ['reference' => $transaction->tnx]),
        ]);
    }

    public function status(Request $request, string $reference, PayHeroStkClient $client): JsonResponse
    {
        $payment = DB::table('mpesa_stk_requests')
            ->where('external_reference', $reference)
            ->where('user_id', $request->user()->id)
            ->first();
        abort_unless($payment, 404);

        $transaction = Transaction::find($payment->transaction_id);
        $recoverUncreditedTerminalDeposit = $transaction
            && $transaction->status === TxnStatus::Success
            && $this->needsTerminalCredit($payment, $transaction);

        // Local environments are not publicly reachable for a provider callback.
        // Confirm through the authenticated status API while the customer is on this page.
        if (in_array($payment->status, ['initiating', 'queued'], true) || $recoverUncreditedTerminalDeposit) {
            try {
                $verified = $client->status((string) ($payment->provider_reference ?: $reference));
                if (($verified['success'] ?? false) && strtoupper((string) ($verified['status'] ?? '')) === 'SUCCESS') {
                    $this->completePayment((int) $payment->id, $verified, 'M-Pesa payment confirmed');
                } elseif ($recoverUncreditedTerminalDeposit) {
                    DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                        'status' => 'review',
                        'response_payload' => json_encode(['verified' => $verified]),
                        'updated_at' => now(),
                    ]);
                } elseif (strtoupper((string) ($verified['status'] ?? '')) === 'FAILED') {
                    DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                        'status' => 'failed',
                        'response_payload' => json_encode(['verified' => $verified]),
                        'updated_at' => now(),
                    ]);
                    Transaction::find($payment->transaction_id)?->update(['status' => TxnStatus::Failed, 'approval_cause' => 'M-Pesa payment failed']);
                }
            } catch (\Throwable $exception) {
                Log::warning('M-Pesa status check failed', ['reference' => $reference, 'error' => $exception->getMessage()]);
                if ($recoverUncreditedTerminalDeposit) {
                    DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                        'status' => 'review',
                        'updated_at' => now(),
                    ]);
                }
            }
            $payment = DB::table('mpesa_stk_requests')->where('id', $payment->id)->first();
        }

        return response()->json(['status' => $payment->status]);
    }

    public function callback(Request $request, PayHeroStkClient $client): JsonResponse
    {
        abort_unless(hash_equals((string) config('services.payhero.callback_token'), (string) $request->query('token')), 403);

        $callback = $request->input('response', []);
        $reference = $callback['ExternalReference'] ?? null;
        abort_unless($reference, 422);

        DB::transaction(function () use ($callback, $reference, $client) {
            $payment = DB::table('mpesa_stk_requests')->where('external_reference', $reference)->lockForUpdate()->first();
            if (!$payment) return;
            $transaction = Transaction::find($payment->transaction_id);
            if ($payment->status === 'success'
                && (!$transaction || !$this->needsTerminalCredit($payment, $transaction))) {
                return;
            }

            // Do not trust an inbound callback alone. Confirm the final state over the authenticated API.
            $verified = $client->status((string) ($payment->provider_reference ?: $reference));
            $success = ($verified['success'] ?? false) && strtoupper((string) ($verified['status'] ?? '')) === 'SUCCESS';
            $amountMatches = isset($callback['Amount']) && (int) round((float) $callback['Amount']) === (int) $payment->amount;

            if (!$success || !$amountMatches) {
                DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                    'status' => $payment->status === 'success' || $success ? 'review' : 'failed',
                    'response_payload' => json_encode(['callback' => $callback, 'verified' => $verified]),
                    'updated_at' => now(),
                ]);
                return;
            }

            $this->completePayment((int) $payment->id, ['callback' => $callback, 'verified' => $verified], 'M-Pesa payment confirmed');
        });

        return response()->json(['ok' => true]);
    }

    private function accountsFor(Request $request)
    {
        $accounts = ForexAccount::with('schema')
            ->where('user_id', $request->user()->id)
            ->where('account_type', 'real')
            ->where('status', ForexAccountStatus::Ongoing)
            ->orderByDesc('id')
            ->get();
        $customerBalances = app(\App\Services\CustomerMarketAccounts::class)
            ->forUser((int) $request->user()->id)
            ->keyBy('id');
        $accounts->each(function (ForexAccount $account) use ($customerBalances) {
            $current = $customerBalances->get((string) $account->id);
            if (is_numeric($current['balance'] ?? null)) {
                $account->setAttribute('balance', (float) $current['balance']);
            }
            if (is_numeric($current['equity'] ?? null)) {
                $account->setAttribute('equity', (float) $current['equity']);
            }
        });

        return $accounts;
    }

    /** Default XM-facing M-Pesa range, with a deliberate per-account staff override. */
    private function limitsFor(?ForexAccount $account): array
    {
        $minimum = 2100;
        $maximum = 250000;

        if ($account?->mpesa_limits_enabled) {
            $minimum = is_numeric($account->mpesa_minimum_amount) ? (int) $account->mpesa_minimum_amount : $minimum;
            $maximum = is_numeric($account->mpesa_maximum_amount) ? (int) $account->mpesa_maximum_amount : $maximum;
        }

        return ['minimum' => max(1, $minimum), 'maximum' => max($minimum, $maximum)];
    }

    private function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/\\D+/', '', $phone);
        return str_starts_with($digits, '0') ? $digits : '0' . substr($digits, -9);
    }

    private function completePayment(int $paymentId, array $payload, string $approvalCause): void
    {
        DB::transaction(function () use ($paymentId, $payload, $approvalCause) {
            $payment = DB::table('mpesa_stk_requests')->where('id', $paymentId)->lockForUpdate()->first();
            if (!$payment) return;

            $transaction = Transaction::find($payment->transaction_id);
            if (!$transaction) return;

            if ($transaction->status === TxnStatus::Success) {
                $account = $this->accountForPayment($payment, $transaction);
                if (!$account) return;

                if ($account->trading_account_id && $this->needsTerminalCredit($payment, $transaction)) {
                    try {
                        app(\App\Services\TradingPlatformDepositService::class)->credit($account, $transaction);
                    } catch (\Throwable $exception) {
                        Log::error('Paid M-Pesa deposit could not be credited to trading account', [
                            'reference' => $payment->external_reference,
                            'transaction_id' => $transaction->id,
                            'trading_account_id' => $account->trading_account_id,
                            'error' => $exception->getMessage(),
                        ]);
                        DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                            'status' => 'review',
                            'response_payload' => json_encode(['payment' => $payload, 'credit_error' => $exception->getMessage()]),
                            'updated_at' => now(),
                        ]);
                        return;
                    }

                    $manualData = json_decode($transaction->manual_field_data, true);
                    $manualData = is_array($manualData) && array_values($manualData) !== $manualData ? $manualData : [];
                    $manualData['trading_platform_deposit_status'] = 'Deposited';
                    $transaction->update(['manual_field_data' => json_encode($manualData)]);
                }

                DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                    'status' => 'success',
                    'response_payload' => json_encode($payload),
                    'updated_at' => now(),
                ]);
                return;
            }

            $updated = Txn::update($transaction->tnx, TxnStatus::Success, $transaction->user_id, $approvalCause);
            $transaction->refresh();
            $depositApplied = $updated && $transaction->status === TxnStatus::Success;
            DB::table('mpesa_stk_requests')->where('id', $payment->id)->update([
                'status' => $depositApplied ? 'success' : 'review',
                'response_payload' => json_encode($payload),
                'updated_at' => now(),
            ]);
        });
    }

    private function needsTerminalCredit(object $payment, Transaction $transaction): bool
    {
        if (!$this->terminalAccountFor($payment, $transaction)) {
            return false;
        }

        $manualData = json_decode($transaction->manual_field_data, true);
        return !is_array($manualData) || ($manualData['trading_platform_deposit_status'] ?? null) !== 'Deposited';
    }

    private function terminalAccountFor(object $payment, Transaction $transaction): ?ForexAccount
    {
        $account = $this->accountForPayment($payment, $transaction);
        return $account && $account->trading_account_id ? $account : null;
    }

    private function accountForPayment(object $payment, Transaction $transaction): ?ForexAccount
    {
        return ForexAccount::whereKey($payment->forex_account_id)
            ->where('user_id', $payment->user_id)
            ->where('login', $transaction->target_id)
            ->first();
    }
}
