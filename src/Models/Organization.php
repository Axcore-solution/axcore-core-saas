<?php

namespace Axcore\CoreSaas\Models;

use Axcore\CoreSaas\Support\Color;
use Axcore\CoreSaas\Support\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Organization extends Model
{
    public const DEFAULT_BRAND = '#382dd7';

    protected $fillable = [
        'name', 'slug', 'logo_path', 'brand_color', 'billing_email', 'address', 'phone', 'currency', 'locale',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(PlanSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(PlanSubscription::class)
            ->whereIn('status', ['trialing', 'active', 'past_due', 'cancelled'])
            ->latestOfMany();
    }

    public function ledgerAccounts(): HasMany
    {
        return $this->hasMany(LedgerAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** Currency this organization is billed in by the central billing hub: USD, EUR or GBP (anything else, e.g. PKR/INR, is billed in USD). */
    public function billingCurrency(): string
    {
        $currency = strtoupper((string) $this->currency);

        return in_array($currency, ['USD', 'EUR', 'GBP'], true) ? $currency : 'USD';
    }

    public function brandColor(): string
    {
        return Color::normalize($this->brand_color, self::DEFAULT_BRAND);
    }

    /**
     * Path of the logo on the public disk. Older rows stored a full URL
     * (https://host/storage/logos/x.png); those are normalised to "logos/x.png".
     */
    public function logoDiskPath(): ?string
    {
        $path = (string) $this->logo_path;

        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            $path = (string) parse_url($path, PHP_URL_PATH);
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return $path !== '' && ! str_contains($path, '..') ? $path : null;
    }

    public function logoFile(): ?string
    {
        $path = $this->logoDiskPath();

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->path($path) : null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->logoDiskPath();

        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /** Embedded copy of the logo for PDFs (dompdf never fetches remote URLs). */
    public function logoDataUri(): ?string
    {
        return Pdf::dataUri($this->logoFile());
    }

    public function initials(int $max = 2): string
    {
        $words = preg_split('/[\s\-_]+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: ['G'];
        $letters = array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, $max));

        return implode('', $letters) ?: 'G';
    }
}
