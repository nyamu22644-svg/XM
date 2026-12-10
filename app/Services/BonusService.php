<?php

namespace App\Services;

use App\Enums\TxnStatus;
use App\Enums\TxnType;
use App\Models\Bonus;
use App\Models\BonusTransaction;
use App\Models\ForexAccount;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Txn;

class BonusService
{
    protected $forexApiService;

    public function __construct(ForexApiService $forexApiService)
    {
        $this->forexApiService = $forexApiService;
    }

    public function addOrSubtractBonusToAccount($accountTargetType, $accountTargetId, $amount, $comment, $type, bool $rejectInsufficientCredit = false): void
    {
        if ($accountTargetType !== 'forex') {
            throw new RuntimeException(__('Unsupported account type for a manual bonus adjustment.'));
        }

        if (!in_array($type, ['add', 'subtract'], true)) {
            throw new RuntimeException(__('Unsupported manual bonus adjustment.'));
        }

        $scaledAmount = BigDecimal::of((string) apply_cent_account_adjustment($accountTargetId, (string) $amount));

        if ($type === 'subtract') {
            $balanceResponse = $this->forexApiService->getBalance(['login' => $accountTargetId]);
            $credit = $balanceResponse['result']['credit'] ?? null;

            if (!($balanceResponse['success'] ?? false) || !is_numeric($credit)) {
                throw new RuntimeException(__('Could not verify the account credit. No bonus adjustment was made.'));
            }

            $availableCredit = BigDecimal::of($credit);
            if ($availableCredit->compareTo(BigDecimal::zero()) < 0) {
                throw new RuntimeException(__('The account credit is invalid. No bonus adjustment was made.'));
            }

            if ($scaledAmount->compareTo($availableCredit) > 0) {
                if ($rejectInsufficientCredit) {
                    throw new RuntimeException(__('The amount exceeds the available account credit.'));
                }

                if ($availableCredit->compareTo(BigDecimal::zero()) === 0) {
                    return;
                }

                $scaledAmount = $availableCredit;
            }
        }

        $response = $this->forexApiService->bonusOperation([
            'login' => $accountTargetId,
            'Amount' => $scaledAmount->toFloat(),
            'type' => $type === 'add' ? 1 : 2,
            'TransactionComments' => $comment,
        ]);

        if (!$this->forexApiService->accountOperationSucceeded($response)) {
            $reason = $response['messages'] ?? $response['message'] ?? json_encode($response);
            if (!is_string($reason)) {
                $reason = json_encode($reason) ?: __('Unknown provider response.');
            }
            throw new RuntimeException(__('Forex bonus operation failed. Response: ') . $reason);
        }
    }

    public function addBonus(Request $request, User $user): array
    {
        $type = $request->input('bonus_type');
        $amount = BigDecimal::of((string) $request->input('amount'));
        $accountTargetId = $request->input('target_id');
        $accountTargetType = $request->input('target_type');
        $comment = $request->input('comment') ?: 'N/A';

        $forexAccount = ForexAccount::where('user_id', $user->id)
            ->where('login', $accountTargetId)
            ->where('account_type', 'real')
            ->firstOrFail();

        $description = $type === 'add'
            ? 'Bonus rewarded to ' . $forexAccount->account_name . ' forex account'
            : 'Bonus deducted from ' . $forexAccount->account_name . ' forex account';

        $this->addOrSubtractBonusToAccount($accountTargetType, $accountTargetId, $amount, $comment, $type, true);

        DB::transaction(function () use ($amount, $type, $description, $user, $comment, $accountTargetId, $accountTargetType, $forexAccount) {
            $transaction = Txn::new(
                $amount->toFloat(),
                0,
                $amount->toFloat(),
                'admin',
                $description,
                $type === 'add' ? TxnType::Bonus : TxnType::BonusSubtract,
                TxnStatus::Success,
                null,
                null,
                $user->id,
                Auth::id(),
                'Admin',
                [],
                $comment,
                $accountTargetId,
                $accountTargetType
            );

            $bonusTransaction = new BonusTransaction();
            $bonusTransaction->account_id = $forexAccount->id;
            $bonusTransaction->transaction_id = $transaction->id;
            $bonusTransaction->bonus_id = 0;
            $bonusTransaction->account_target_id = $accountTargetId;
            $bonusTransaction->account_type = 'forex';
            $bonusTransaction->given_by = 'Admin';
            $bonusTransaction->bonus_amount = $type === 'add' ? $amount->toFloat() : -$amount->toFloat();
            $bonusTransaction->bonus_amount_left = $type === 'add' ? $amount->toFloat() : -$amount->toFloat();
            $bonusTransaction->bonus_removal_type = 'N/A';
            $bonusTransaction->bonus_removal_amount = 'N/A';
            $bonusTransaction->save();
        });

        return ['status' => 'success', 'message' => $description];
    }

    public function assignBonusToAccountType(Bonus $bonus, $forexAccountTypes, $type = 'forex'): void
    {
        if ($type === 'forex') {
            $bonus->forex_schemas()->sync($forexAccountTypes);
        }
    }
}
