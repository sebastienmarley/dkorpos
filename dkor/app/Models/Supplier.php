<?php

namespace App\Models;

use App\Actions\QueuePriceChangeLabels;
use App\Casts\MoneyCast;
use App\Enums\SupplierType;
use App\Support\Money;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property SupplierType $type
 * @property string $name
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address_civic
 * @property string|null $address_apartment
 * @property string|null $address_street
 * @property string|null $address_city
 * @property string|null $address_province
 * @property string|null $address_country
 * @property string|null $address_postal_code
 * @property string|null $account_number
 * @property int|null $bank_account
 * @property int|null $currency_id
 * @property float $early_payment_discount_percent
 * @property int|null $early_payment_discount_days
 * @property bool $early_payment_next_month
 * @property string|null $payment_address_civic
 * @property string|null $payment_address_apartment
 * @property string|null $payment_address_street
 * @property string|null $payment_address_city
 * @property string|null $payment_address_province
 * @property string|null $payment_address_country
 * @property string|null $payment_address_postal_code
 * @property string|null $order_email
 * @property float $base_multiplier
 * @property float $customs_fee
 * @property float $shipping_fee
 * @property Money|null $prepaid_amount
 * @property bool $collect
 * @property int|null $default_shipping_supplier_id
 * @property float $price_multiplier
 * @property bool $orderable
 * @property bool $custom_made
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'type', 'name', 'phone', 'email',
    'address_civic', 'address_apartment', 'address_street', 'address_city',
    'address_province', 'address_country', 'address_postal_code',
    'account_number', 'bank_account', 'currency_id', 'early_payment_discount_percent', 'early_payment_discount_days', 'early_payment_next_month',
    'payment_address_civic', 'payment_address_apartment', 'payment_address_street',
    'payment_address_city', 'payment_address_province', 'payment_address_country',
    'payment_address_postal_code',
    'order_email', 'base_multiplier', 'customs_fee', 'shipping_fee', 'prepaid_amount', 'collect', 'default_shipping_supplier_id', 'price_multiplier', 'orderable', 'custom_made', 'is_active',
])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected $attributes = [
        'base_multiplier' => 2,
        'customs_fee' => 0,
        'shipping_fee' => 0,
        'prepaid_amount' => 0,
        'collect' => false,
        'custom_made' => false,
        'early_payment_discount_percent' => 0,
        'early_payment_next_month' => false,
    ];

    protected $casts = [
        'type' => SupplierType::class,
        'base_multiplier' => 'float',
        'customs_fee' => 'float',
        'shipping_fee' => 'float',
        'prepaid_amount' => MoneyCast::class,
        'collect' => 'boolean',
        'early_payment_discount_percent' => 'float',
        'early_payment_discount_days' => 'integer',
        'early_payment_next_month' => 'boolean',
        'price_multiplier' => 'float',
        'orderable' => 'boolean',
        'custom_made' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Supplier $supplier): void {
            $supplier->price_multiplier = $supplier->computePriceMultiplier();

            if (! $supplier->is_active) {
                $supplier->orderable = false;
            }
        });

        static::saved(function (Supplier $supplier): void {
            if ($supplier->wasChanged('price_multiplier')) {
                app(QueuePriceChangeLabels::class)->forSupplier($supplier->id);
            }
        });
    }

    /**
     * Le taux de change provient de la devise du fournisseur (0 si aucune devise).
     */
    public function exchangeRate(): float
    {
        return (float) $this->currency?->rate;
    }

    /**
     * Code de la devise du fournisseur; CAD sans devise.
     */
    public function currencyCode(): string
    {
        return $this->currency_id === null ? 'CAD' : $this->currency->code;
    }

    /**
     * Taux qui convertit en CAD un montant dans la devise du fournisseur (ADR 0016) : celui de sa devise, 1 sans devise.
     * Un taux égal à 1 (CAD, que PostgreSQL rend « 1.000000 ») donne toujours « 1 » : les appelants y reconnaissent
     * un fournisseur en dollars canadiens.
     */
    public function conversionRate(): string
    {
        $rate = $this->currency?->getRawOriginal('rate');

        return $rate !== null && (float) $rate > 0 && (float) $rate !== 1.0 ? (string) $rate : '1';
    }

    public function computePriceMultiplier(): float
    {
        return round(
            (float) $this->base_multiplier
            + $this->exchangeRate()
            + (float) $this->customs_fee
            + (float) $this->shipping_fee,
            4,
        );
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** @return HasMany<SupplierOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(SupplierOrder::class);
    }

    /** @return HasMany<Reception, $this> */
    public function receptions(): HasMany
    {
        return $this->hasMany(Reception::class);
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** @return HasMany<PriceList, $this> */
    public function priceLists(): HasMany
    {
        return $this->hasMany(PriceList::class);
    }

    /**
     * Services que ce fournisseur offre (pivot : cost, selling_price).
     *
     * @return BelongsToMany<Service, $this, ServiceSupplier>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->using(ServiceSupplier::class)->withPivot(['id', 'cost', 'selling_price'])->withTimestamps();
    }
}
