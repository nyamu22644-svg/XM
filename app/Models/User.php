<?php

namespace App\Models;

use App\Enums\ForexAccountStatus;
use App\Enums\TxnStatus;
use App\Enums\TxnType;
use App\Scopes\ExcludeGracePeriodScope;
use App\Traits\UserFilterable;
use Carbon\Carbon;
use Coderflex\LaravelTicket\Concerns\HasTickets;
use Coderflex\LaravelTicket\Contracts\CanUseTickets;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements CanUseTickets, MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasTickets,UserFilterable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'crm_customer_ref',
        'keycloak_subject',
        'keycloak_linked_at',
        'keycloak_invitation_token',
        'keycloak_invitation_expires_at',
        'ranking_id',
        'rankings',
        'avatar',
        'first_name',
        'last_name',
        'country',
        'phone',
        'phone_verified_at',
        'username',
        'email',
        'email_verified_at',
        'marketing_consent',
        'in_grace_period',
        'gender',
        'date_of_birth',
        'city',
        'zip_code',
        'address',
        'comment',
        'balance',
        'profit_balance',
        'status',
        'ib_login',
        'ib_balance',
        'ib_status',
        'ib_group_id',
        'is_multi_ib',
        'account_limit',
        'kyc',
        'kyc_credential',
        'kyc_level3_credential',
        'kyc_token',
        'kyc_created_at',
        'risk_profile_tags',
        'google2fa_secret',
        'two_fa',
        'deposit_status',
        'withdraw_status',
        'transfer_status',
        'ref_id',
        'password',
        'notes',
        'provider_name',
        'provider_id',
        'user_theme',
        'verification_code',
        'verification_code_expires_at',

    ];

    protected $appends = [
        'full_name', 'kyc_time', 'kyc_type', 'total_profit','total_deposit','total_invest',
    ];

    protected $dates = ['kyc_time'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'marketing_consent' => 'boolean',
        'keycloak_linked_at' => 'datetime',
        'keycloak_invitation_expires_at' => 'datetime',
        'two_fa' => 'boolean',
    ];
    public function markEmailAsVerified()
    {
        if (!$this->hasVerifiedEmail()) {
            $this->forceFill([
                'email_verified_at' => now(),
                'in_grace_period' => false,
            ])->save();

            // Optionally trigger an event if needed
            event(new \Illuminate\Auth\Events\Verified($this));
        }

        return true;
    }
    public function staff()
    {
        return $this->belongsToMany(Admin::class, 'staff_user', 'user_id', 'staff_id')
            ->select('admins.id', 'admins.first_name', 'admins.last_name', 'admins.email');
    }


    public function riskProfileTags()
    {
        return $this->belongsToMany(RiskProfileTag::class, 'risk_profile_tag_user');
    }


    public function leverageUpdates()
    {
        return $this->hasMany(LeverageUpdate::class, 'user_id');
    }

    public function notes()
    {
        return $this->hasMany(Note::class, 'user_id');
    }
    
    public function getUpdatedAtAttribute(): string
    {
        return Carbon::parse($this->attributes['updated_at'])->format('M d Y h:i');
    }

    public function getFullNameAttribute(): string
    {
        $firstName = $this->attributes['first_name'] ?? 'fname';
        $lastName = $this->attributes['last_name'] ?? 'lname';

        return ucwords("{$firstName} {$lastName}");
//        return ucwords("{$this->attributes['first_name']} {$this->attributes['last_name']}");
    }
    public function kycs()
    {
        return $this->belongsToMany(Kyc::class);
    }
    public function getKycTypeAttribute(): string
    {
        if (isset($this->attributes['kyc_credential']) && !empty($this->attributes['kyc_credential'])) {
            $kycCredential = json_decode($this->attributes['kyc_credential'], true);
            if (is_array($kycCredential) && isset($kycCredential['kyc_type_of_name'])) {
                return $kycCredential['kyc_type_of_name'];
            }
        }
        return '';
    }
    public function getKycTypeLevel3Attribute(): string
    {
        if (isset($this->attributes['kyc_level3_credential']) && !empty($this->attributes['kyc_level3_credential'])) {
            $kycCredential = json_decode($this->attributes['kyc_level3_credential'], true);
            if (is_array($kycCredential) && isset($kycCredential['kyc_type_of_name'])) {
                return $kycCredential['kyc_type_of_name'];
            }
        }

        return '';
    }
    public function getKycTimeAttribute(): string
    {
        if (isset($this->attributes['kyc_credential'])) {
            $kycCredential = json_decode($this->attributes['kyc_credential'], true);
            if (is_array($kycCredential) && isset($kycCredential['kyc_time_of_time'])) {
                return $kycCredential['kyc_time_of_time'];
            }
        }

        return '';
    }
    public function getKycTimeLevel3Attribute(): string
    {
        if (isset($this->attributes['kyc_level3_credential'])) {
            $kycCredential = json_decode($this->attributes['kyc_level3_credential'], true);
            if (is_array($kycCredential) && isset($kycCredential['kyc_time_of_time'])) {
                return $kycCredential['kyc_time_of_time'];
            }
        }

        return '';
    }
    public function getTotalProfitAttribute(): string
    {
        return $this->totalProfit();
    }

    public function getTotalDepositAttribute(): string
    {
        return $this->totalDeposit();
    }
    public function getTotalInvestAttribute(): string
    {
        return $this->totalInvestment();
    }
    public function user_metas()
    {
        return $this->hasMany(UserMeta::class);
    }
    public function ibQuestionAnswers()
    {
        return $this->hasOne(IbQuestionAnswer::class);
    }
    public function referralRelationship()
    {
        return $this->hasOne(ReferralRelationship::class,'user_id');
    }

    public function totalProfit($days = null)
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Referral)
                ->orWhere('type', TxnType::SignupBonus)
                ->orWhere('type', TxnType::Interest)
                ->orWhere('type', TxnType::Bonus);

        });

        if (null != $days) {
            $sum->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }
        $sum = $sum->sum('amount');

        return round($sum, 2);
    }

    public function accounts()
    {
        return $this->hasMany(Account::class, 'user_id');
    }
    public function ForexAccounts()
    {
        return $this->hasMany(ForexAccount::class, 'user_id');
    }
    public function transaction()
    {
        return $this->hasMany(Transaction::class, 'user_id');
    }
    public function metaTransaction()
    {
        return $this->hasMany(MetaTransaction::class, 'user_id');
    }
    public function metaDeals()
    {
        return $this->hasMany(MetaDeal::class, 'user_id');
    }
    public function realTradingAccounts()
    {
        return $this->hasMany(ForexAccount::class)->where('account_type', 'real')
            ->where('status', ForexAccountStatus::Ongoing);

    }


    public function totalRoiProfit()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Interest);
        })->sum('amount');

        return round($sum, 2);
    }
    public function totalWalletBalance()
    {
        $sum = $this->accounts()->sum('amount');

        return round($sum, 2);
    }

    public function getReferrals()
    {
        return ReferralProgram::all()->map(function ($program) {
            return ReferralLink::getReferral($this, $program);
        });
    }
    public function getReferral()
    {
        return $this->hasOne(ReferralLink::class, 'user_id');

    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'ref_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'ref_id');
    }


// Ensure this function is part of a class where `mt5_total_balance` is defined.

    public function totalDeposit($days = null)
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Deposit)
                ->orWhere('type', TxnType::ManualDeposit);
        });
        if (null != $days) {
            $sum->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }
        $sum = $sum->sum('amount');
        return round($sum, 2);
    }
    public function totalRebateMeta($days = null)
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::IbBonus);
        });
        if (null != $days) {
            $sum->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }
        $sum = $sum->sum('amount');
        return round($sum, 2);
    }

    public function totalVolumeMeta($days = null)
    {
        $sum = $this->metaDeals();
        if (null != $days) {
            $sum->where('time', '>=', Carbon::now()->subDays((int) $days));
        }
        $sum = $sum->sum('volume')/10000;
        return round($sum, 2);
    }
    public function totalReferralsDeposit($days = null)
    {
//        dd($this->referrals()->pluck('id'));
        $query = Transaction::query()
            ->where('status', TxnStatus::Success)
            ->where(function ($query) {
                $query->where('type', TxnType::Deposit)
                    ->orWhere('type', TxnType::ManualDeposit);
            })
            ->whereIn('user_id', $this->referrals()->pluck('id'));

        if ($days !== null) {
            $query->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }

        return round($query->sum('amount'), 2);
    }
    public function totalReferralsWithdraw($days = null)
    {

        $query = Transaction::query()
            ->where('status', TxnStatus::Success)
            ->where(function ($query) {
                $query->where('type', TxnType::Withdraw)
                    ->orWhere('type', TxnType::WithdrawAuto);
            })
            ->whereIn('user_id', $this->referrals()->pluck('id'));

        if ($days !== null) {
            $query->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }

        return round($query->sum('amount'), 2);
    }
    public function totalRebate($days = null)
    {
        $query = Transaction::query()
            ->where('user_id', $this->id) // Add this line to filter by the current user
            ->where('status', TxnStatus::Success)
            ->where(function ($query) {
                $query->where('type', TxnType::IbBonus);
            });
        if ($days !== null) {
            $query->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }

        return round($query->sum('amount'), 2);
    }



    public function totalInvestment()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Deposit);
        })->sum('amount');

        return round($sum, 2);
    }

    public function totalDepositBonus()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('target_id', '!=', null)
                ->where('target_type', 'deposit')
                ->where('type', TxnType::Referral);
        })->sum('amount');

        return round($sum, 2);

    }

    public function totalInvestBonus()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('target_id', '!=', null)
                ->where('target_type', 'investment')
                ->where('type', TxnType::Referral);
        })->sum('amount');

        return round($sum, 2);
    }

    public function totalWithdraw($days = null)
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Withdraw)
                ->orWhere('type', TxnType::WithdrawAuto);
        });
        if (null != $days) {
            $sum->where('created_at', '>=', Carbon::now()->subDays((int) $days));
        }
        $sum = $sum->sum('amount');
        return round($sum, 2);
    }

    public function totalTransfer()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::SendMoney);
        })->sum('amount');

        return round($sum, 2);
    }

    public function totalReferralProfit()
    {
        $sum = $this->transaction()->where('status', TxnStatus::Success)->where(function ($query) {
            $query->where('type', TxnType::Referral);
        })->sum('amount');

        return round($sum, 2);
    }
    public function totalForexBalance()
    {
        $sum = $this->realTradingAccounts()->sum('balance');

        return round($sum, 2);
    }
    public function totalForexEquity()
    {
        $sum = $this->realTradingAccounts()->sum('equity');

        return round($sum, 2);
    }

    public function rank()
    {
        return $this->belongsTo(Ranking::class, 'ranking_id');
    }
    public function ibGroup()
    {
        return $this->belongsTo(IbGroup::class, 'ib_group_id');
    }

    public function ticket(): HasMany
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    public function rankAchieved()
    {
        return count(json_decode($this->rankings, true));
    }

    public function bonuses(){
        return $this->belongsToMany(Bonus::class)->withPivot('transaction_id', 'account_target_id', 'account_target_type', 'added_by', 'type', 'amount');
    }

    protected function google2faSecret(): Attribute
    {
        return new Attribute(
            get: fn ($value) => $value != null ? decrypt($value) : $value,
            set: fn ($value) => encrypt($value),
        );
    }
    public function customerGroups()
    {
        return $this->belongsToMany(CustomerGroup::class,'customer_group_has_customers');
    }
    public function scopeApplyFilters(Builder $query, $filters)
    {
        if (!empty($filters['global_search'])) {
            $search = $filters['global_search'];
            $query->where(function($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['phone'])) {
            $query->where('phone', 'like', "%" . $filters['phone'] . "%");
        }

        if (!empty($filters['country'])) {
            $query->where('country', 'like', "%" . $filters['country'] . "%");
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['created_at'])) {
            $query->whereDate('created_at', $filters['created_at']);
        }

        if (!empty($filters['tag'])) {
            $query->where('comment', 'like', "%" . $filters['tag'] . "%");
        }

        return $query;
    }
    protected static function booted()
    {
        static::addGlobalScope(new ExcludeGracePeriodScope);
    }
}
