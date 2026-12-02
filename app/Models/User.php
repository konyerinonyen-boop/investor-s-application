<?php

namespace App\Models;

use App\Models\Document;
use App\Models\EquityHolding;
use App\Models\EquityInvestment;
use App\Models\EquityListing;
use App\Models\EquityMarketplaceTrade;
use App\Models\EquityOwnershipTransaction;
use App\Models\KycProfile;
use App\Models\Loan;
use App\Models\Payment;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Notifications\VerifyEmailNotification;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName, MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, MustVerifyEmailTrait, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'status',
        'kyc_status',
        'country',
        'account_type',
        'google_id',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function getFilamentName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->can('access admin panel');
    }

    public function kycProfile(): HasOne
    {
        return $this->hasOne(KycProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function investments(): HasMany
    {
        return $this->hasMany(EquityInvestment::class, 'investor_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'investor_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    /*
     * Do not define a custom notifications() relationship here.
     * Laravel's Notifiable trait provides it automatically.
     * It uses notifiable_type and notifiable_id.
     */

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasManyThrough(
            WalletTransaction::class,
            Wallet::class
        );
    }

    public function equityHoldings(): HasMany
    {
        return $this->hasMany(EquityHolding::class, 'investor_id');
    }

    public function equityOwnershipTransactions(): HasMany
    {
        return $this->hasMany(
            EquityOwnershipTransaction::class,
            'investor_id'
        );
    }

    public function equityListings(): HasMany
    {
        return $this->hasMany(EquityListing::class, 'seller_id');
    }

    public function marketplaceSales(): HasMany
    {
        return $this->hasMany(
            EquityMarketplaceTrade::class,
            'seller_id'
        );
    }

    public function marketplacePurchases(): HasMany
    {
        return $this->hasMany(
            EquityMarketplaceTrade::class,
            'buyer_id'
        );
    }
}
