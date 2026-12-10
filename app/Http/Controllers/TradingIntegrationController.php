<?php

namespace App\Http\Controllers;

use App\Enums\KYCStatus;
use App\Models\User;
use App\Models\ForexAccount;
use App\Services\TradingPlatformClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class TradingIntegrationController extends Controller
{
    public function eligibility(Request $request, string $crmCustomerRef)
    {
        $user = User::where('crm_customer_ref', $crmCustomerRef)->first();
        if (!$user) {
            return response()->json([
                'error' => ['code' => 'NOT_FOUND', 'message' => 'CRM customer reference not found'],
            ], 404);
        }

        $kyc = (int) ($user->kyc ?? 0);
        $active = (int) ($user->status ?? 0) !== 0;

        $restrictions = [];
        if (!$active) {
            $restrictions[] = 'NO_SIGN_IN';
            $restrictions[] = 'NO_ACCOUNT_CREATION';
            $restrictions[] = 'NO_NEW_ORDERS';
            $restrictions[] = 'NO_CREDITS';
        }

        if ($kyc < KYCStatus::Level1->value) {
            $restrictions[] = 'NO_ACCOUNT_CREATION';
            $restrictions[] = 'NO_NEW_ORDERS';
        } elseif ($kyc >= KYCStatus::Level1->value && $kyc < KYCStatus::Level2->value) {
            $restrictions[] = 'NO_REAL_ACCOUNT_CREATION';
            $restrictions[] = 'NO_REAL_TRADING';
        }

        $eligibility = match (true) {
            $kyc === KYCStatus::Rejected->value || $kyc === KYCStatus::RejectLevel3->value => 'REJECTED',
            $kyc === KYCStatus::Expired->value => 'EXPIRED',
            $kyc === KYCStatus::Abandoned->value || !$active => 'BLOCKED',
            $kyc >= KYCStatus::Level2->value => 'APPROVED',
            default => 'PENDING',
        };

        return response()->json([
            'crmCustomerRef' => $user->crm_customer_ref,
            'eventVersion' => (int) Carbon::parse($user->updated_at)->getTimestamp(),
            'updatedAt' => Carbon::parse($user->updated_at)->toIso8601String(),
            'eligibility' => $eligibility,
            'consent' => $active ? 'ACTIVE' : 'WITHDRAWN',
            'restrictions' => array_values(array_unique($restrictions)),
        ]);
    }

    public function accounts(Request $request, string $crmCustomerRef)
    {
        $user = User::where('crm_customer_ref', $crmCustomerRef)->first();
        if (!$user) {
            return response()->json([
                'error' => ['code' => 'NOT_FOUND', 'message' => 'CRM customer reference not found'],
            ], 404);
        }

        $accounts = $user->ForexAccounts()
            ->when($request->query('environment'), function ($query, $environment) {
                $query->where('account_type', strtolower((string) $environment) === 'real' ? 'real' : 'demo');
            })
            ->get();

        return response()->json(['data' => $accounts]);
    }

    public function linkKeycloak(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'crmCustomerRef' => ['required', 'string', 'max:128'],
            'keycloakSubject' => ['required', 'string', 'max:255'],
            'invitationToken' => ['required', 'string', 'max:128'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => $validator->errors()->first()],
            ], 422);
        }

        $user = User::where('crm_customer_ref', $request->crmCustomerRef)->first();
        if (!$user || !$user->keycloak_invitation_token || !hash_equals($user->keycloak_invitation_token, $request->invitationToken)) {
            return response()->json([
                'error' => ['code' => 'INVALID_INVITATION', 'message' => 'Keycloak invitation is invalid'],
            ], 409);
        }
        if (!$user->keycloak_invitation_expires_at || now()->isAfter($user->keycloak_invitation_expires_at)) {
            return response()->json([
                'error' => ['code' => 'INVITATION_EXPIRED', 'message' => 'Keycloak invitation has expired'],
            ], 410);
        }
        if ($user->keycloak_subject && !hash_equals($user->keycloak_subject, $request->keycloakSubject)) {
            return response()->json([
                'error' => ['code' => 'CONFLICT', 'message' => 'CRM customer is linked to another Keycloak subject'],
            ], 409);
        }

        $subjectOwner = User::where('keycloak_subject', $request->keycloakSubject)
            ->where('id', '!=', $user->id)
            ->exists();
        if ($subjectOwner) {
            return response()->json([
                'error' => ['code' => 'CONFLICT', 'message' => 'Keycloak subject is linked to another CRM customer'],
            ], 409);
        }

        $user->forceFill([
            'keycloak_subject' => $request->keycloakSubject,
            'keycloak_linked_at' => now(),
            'keycloak_invitation_token' => null,
            'keycloak_invitation_expires_at' => null,
        ])->save();

        return response()->json([
            'crmCustomerRef' => $user->crm_customer_ref,
            'keycloakSubject' => $user->keycloak_subject,
            'linkedAt' => $user->keycloak_linked_at->toIso8601String(),
        ]);
    }

    public function createInvitation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'crmCustomerRef' => ['required', 'string', 'max:128'],
            'expiresInSeconds' => ['sometimes', 'integer', 'min:300', 'max:604800'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => $validator->errors()->first()],
            ], 422);
        }

        $user = User::where('crm_customer_ref', $request->crmCustomerRef)->first();
        if (!$user) {
            return response()->json([
                'error' => ['code' => 'NOT_FOUND', 'message' => 'CRM customer reference not found'],
            ], 404);
        }

        $token = Str::random(64);
        $expires = now()->addSeconds((int) ($request->expiresInSeconds ?? 3600));
        $user->forceFill([
            'keycloak_invitation_token' => $token,
            'keycloak_invitation_expires_at' => $expires,
        ])->save();

        return response()->json([
            'crmCustomerRef' => $user->crm_customer_ref,
            'invitationToken' => $token,
            'expiresAt' => $expires->toIso8601String(),
        ]);
    }

    public function createAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'crmCustomerRef' => ['required', 'string', 'max:128'],
            'environment' => ['required', 'in:DEMO,REAL'],
            'accountGroupCode' => ['required', 'string', 'min:2', 'max:64'],
            'currency' => ['required', 'string', 'size:3'],
            'accountMode' => ['required', 'in:HEDGING,NETTING'],
            'leverage' => ['required', 'numeric', 'min:1'],
            'forexAccountId' => ['sometimes', 'integer', 'exists:forex_accounts,id'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => $validator->errors()->first()],
            ], 422);
        }

        $user = User::where('crm_customer_ref', $request->crmCustomerRef)->first();
        if (!$user) {
            return response()->json([
                'error' => ['code' => 'NOT_FOUND', 'message' => 'CRM customer reference not found'],
            ], 404);
        }

        $kyc = (int) ($user->kyc ?? 0);
        $active = (int) ($user->status ?? 0) !== 0;
        $required = $request->environment === 'REAL' ? KYCStatus::Level2->value : KYCStatus::Level1->value;
        if (!$active) {
            return response()->json([
                'error' => ['code' => 'CUSTOMER_BLOCKED', 'message' => 'Customer account is blocked'],
            ], 403);
        }
        if ($kyc < $required) {
            return response()->json([
                'error' => ['code' => 'KYC_REQUIRED', 'message' => 'Customer has not reached the required KYC level'],
            ], 422);
        }

        $idempotencyKey = (string) $request->header('Idempotency-Key');
        if (strlen($idempotencyKey) < 16 || strlen($idempotencyKey) > 128) {
            return response()->json([
                'error' => ['code' => 'MISSING_IDEMPOTENCY_KEY', 'message' => 'Idempotency-Key header is required'],
            ], 400);
        }

        $payload = [
            'crmCustomerRef' => $request->crmCustomerRef,
            'environment' => $request->environment,
            'accountGroupCode' => $request->accountGroupCode,
            'currency' => strtoupper($request->currency),
            'accountMode' => $request->accountMode,
            'leverage' => (string) $request->leverage,
        ];

        try {
            $account = app(TradingPlatformClient::class)->createAccount($payload, $idempotencyKey);
            if ($request->filled('forexAccountId')) {
                $forexAccount = ForexAccount::where('id', $request->forexAccountId)
                    ->where('user_id', $user->id)
                    ->first();
                if (!$forexAccount) {
                    return response()->json([
                        'error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'CRM forex account was not found for this customer'],
                    ], 404);
                }
                $forexAccount->forceFill([
                    'trading_account_id' => $account['id'] ?? null,
                    'trading_account_number' => $account['accountNumber'] ?? null,
                    'trading_environment' => $account['environment'] ?? $request->environment,
                    'trading_platform_status' => $account['status'] ?? 'ACTIVE',
                ])->save();
            }
            return response()->json($account, 201);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'error' => ['code' => 'TRADING_PLATFORM_ERROR', 'message' => 'Trading account request failed'],
            ], 502);
        }
    }

    public function postBalance(Request $request, string $tradingAccountId)
    {
        $validator = Validator::make($request->all(), [
            'crmCustomerRef' => ['required', 'string', 'max:128'],
            'type' => ['required', 'in:DEPOSIT,WITHDRAWAL,CREDIT,ADJUSTMENT'],
            'amount' => ['required', 'regex:/^\d+(\.\d{1,12})?$/'],
            'currency' => ['required', 'string', 'size:3'],
            'crmReference' => ['required', 'string', 'min:1', 'max:128'],
            'approvedAt' => ['required', 'date'],
        ]);
        if ($validator->fails()) {
            return response()->json([
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => $validator->errors()->first()],
            ], 422);
        }

        $user = User::where('crm_customer_ref', $request->crmCustomerRef)->first();
        if (!$user) {
            return response()->json([
                'error' => ['code' => 'NOT_FOUND', 'message' => 'CRM customer reference not found'],
            ], 404);
        }

        $mapping = ForexAccount::where('trading_account_id', $tradingAccountId)
            ->where('user_id', $user->id)
            ->first();
        if (!$mapping) {
            return response()->json([
                'error' => ['code' => 'ACCOUNT_NOT_FOUND', 'message' => 'Trading account is not mapped to this CRM customer'],
            ], 404);
        }

        $idempotencyKey = (string) $request->header('Idempotency-Key');
        if (strlen($idempotencyKey) < 16 || strlen($idempotencyKey) > 128) {
            return response()->json([
                'error' => ['code' => 'MISSING_IDEMPOTENCY_KEY', 'message' => 'Idempotency-Key header is required'],
            ], 400);
        }

        try {
            $operation = app(TradingPlatformClient::class)->postBalanceOperation(
                $tradingAccountId,
                [
                    'type' => $request->type,
                    'amount' => $request->amount,
                    'currency' => strtoupper($request->currency),
                    'crmReference' => $request->crmReference,
                    'approvedAt' => $request->approvedAt,
                ],
                $idempotencyKey
            );
            return response()->json($operation, 201);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'error' => ['code' => 'TRADING_PLATFORM_ERROR', 'message' => 'Balance operation request failed'],
            ], 502);
        }
    }

    public function ensureCustomerReference(User $user): string
    {
        if (!$user->crm_customer_ref) {
            $user->forceFill(['crm_customer_ref' => (string) Str::uuid()])->save();
        }
        return $user->crm_customer_ref;
    }
}
