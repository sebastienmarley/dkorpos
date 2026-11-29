<?php

namespace App\Models;

use Database\Factories\MerchantPaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mode de paiement du marchand, pour payer les fournisseurs (#172, ADR 0016) : chèque, virement, carte de crédit… Son
 * compte du grand livre (encaisse, ou passif d'une carte de crédit d'entreprise) est crédité par les paiements faits
 * avec ce mode.
 *
 * @property int $id
 * @property string|null $code Mode de référence créé par ReferenceDataSeeder (son nom et son compte se modifient).
 * @property string $name
 * @property int|null $ledger_account_id Compte crédité par les paiements (vide : Encaisse CAD).
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read LedgerAccount|null $ledgerAccount
 */
#[Fillable(['code', 'name', 'ledger_account_id', 'is_active'])]
class MerchantPaymentMethod extends Model
{
    /** @use HasFactory<MerchantPaymentMethodFactory> */
    use HasFactory;

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Modes de référence : code => nom de départ et clé du compte système.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function referenceMethods(): array
    {
        return [
            'cheque' => [__('Chèque'), LedgerAccount::CASH_CAD],
            'cheque_usd' => [__('Chèque USD'), LedgerAccount::CASH_USD],
            'transfer' => [__('Virement'), LedgerAccount::CASH_CAD],
            'card' => [__('Carte de crédit'), LedgerAccount::CASH_CAD],
            'debit' => [__('Prélèvement'), LedgerAccount::CASH_CAD],
        ];
    }

    /**
     * Crée les modes de référence qui manquent (ReferenceDataSeeder), sans toucher à ceux qui existent. Un mode du même
     * nom, sans code, est repris plutôt que doublé.
     */
    public static function ensureReferenceMethods(): void
    {
        foreach (self::referenceMethods() as $code => [$name, $accountKey]) {
            if (static::query()->where('code', $code)->exists()) {
                continue;
            }

            $sameName = static::query()->whereNull('code')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

            if ($sameName !== null) {
                $sameName->update(['code' => $code, 'ledger_account_id' => $sameName->ledger_account_id ?? LedgerAccount::forKey($accountKey)->id]);

                continue;
            }

            static::query()->create(['code' => $code, 'name' => $name, 'ledger_account_id' => LedgerAccount::forKey($accountKey)->id, 'is_active' => true]);
        }
    }

    /**
     * @param  Builder<MerchantPaymentMethod>  $query
     * @return Builder<MerchantPaymentMethod>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @return BelongsTo<LedgerAccount, $this> */
    public function ledgerAccount(): BelongsTo
    {
        return $this->belongsTo(LedgerAccount::class);
    }

    /**
     * Compte crédité par les paiements faits avec ce mode : celui choisi, sinon Encaisse CAD.
     */
    public function cashAccount(): LedgerAccount
    {
        return $this->ledgerAccount ?? LedgerAccount::forKey(LedgerAccount::CASH_CAD);
    }

    /** Les paiements de ce mode sortent de l'encaisse USD : il ne sert qu'aux fournisseurs en devise. */
    public function isUsd(): bool
    {
        return $this->cashAccount()->system_key === LedgerAccount::CASH_USD;
    }
}
