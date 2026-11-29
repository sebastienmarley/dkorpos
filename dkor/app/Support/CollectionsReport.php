<?php

namespace App\Support;

use App\Enums\CustomerPaymentType;
use App\Models\CustomerOrderPayment;
use App\Models\CustomerPaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Encaissements (#175) : les paiements et remboursements des clients d'une période, par jour (date réelle du
 * paiement) et par mode de paiement, pour concilier les dépôts des processeurs et la caisse. Le net est ce qui est
 * entré dans le compte du mode, arrondi au comptant compris : il égale le mouvement de ce compte par les écritures des
 * paiements (ADR 0016).
 *
 * @phpstan-type CollectionRow array{date: CarbonImmutable, method: CustomerPaymentMethod, payments: Money, refunds: Money, rounding: Money, net: Money, count: int}
 */
class CollectionsReport
{
    /**
     * @param  int|null  $storeId  Magasin de la commande; null pour tous les magasins.
     */
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $storeId = null,
    ) {}

    /**
     * Une ligne par jour et par mode, du plus récent au plus ancien jour, puis par nom de mode.
     *
     * @return Collection<int, CollectionRow>
     */
    public function rows(): Collection
    {
        return CustomerOrderPayment::query()
            ->whereIn('type', [CustomerPaymentType::Payment, CustomerPaymentType::Refund])
            ->whereNotNull('customer_payment_method_id')
            ->whereBetween('created_at', [$this->from->startOfDay(), $this->to->endOfDay()])
            ->when($this->storeId !== null, fn (Builder $query) => $query->whereHas('order', fn (Builder $order) => $order->where('store_id', $this->storeId)))
            ->with('paymentMethod.ledgerAccount')
            ->get()
            ->groupBy(fn (CustomerOrderPayment $payment): string => $payment->created_at->toDateString().'|'.$payment->customer_payment_method_id)
            ->map(fn (Collection $payments): array => $this->row($payments))
            ->sort(fn (array $a, array $b): int => [$b['date'], $a['method']->name] <=> [$a['date'], $b['method']->name])
            ->values();
    }

    /**
     * Totaux par mode sur toute la période.
     *
     * @param  Collection<int, CollectionRow>  $rows
     * @return array{payments: Money, refunds: Money, rounding: Money, net: Money}
     */
    public function totals(Collection $rows): array
    {
        return [
            'payments' => Money::sum($rows->pluck('payments')->all()),
            'refunds' => Money::sum($rows->pluck('refunds')->all()),
            'rounding' => Money::sum($rows->pluck('rounding')->all()),
            'net' => Money::sum($rows->pluck('net')->all()),
        ];
    }

    /**
     * Net d'un paiement au compte de son mode : le montant (négatif pour un remboursement) plus l'arrondi au comptant,
     * dans le sens du paiement.
     */
    public static function netCash(CustomerOrderPayment $payment): Money
    {
        $rounding = $payment->rounding_adjustment ?? Money::zero();

        return $payment->amount->plus($payment->type === CustomerPaymentType::Payment ? $rounding : $rounding->negate());
    }

    /**
     * @param  Collection<int, CustomerOrderPayment>  $payments  Paiements d'un même jour et d'un même mode.
     * @return CollectionRow
     */
    private function row(Collection $payments): array
    {
        /** @var CustomerOrderPayment $first */
        $first = $payments->first();
        $isPayment = fn (CustomerOrderPayment $payment): bool => $payment->type === CustomerPaymentType::Payment;
        $net = Money::sum($payments->map(fn (CustomerOrderPayment $payment): Money => self::netCash($payment))->all());
        $amounts = Money::sum($payments->map(fn (CustomerOrderPayment $payment): Money => $payment->amount)->all());

        return [
            'date' => CarbonImmutable::parse($first->created_at->toDateString()),
            'method' => $first->paymentMethod,
            'payments' => Money::sum($payments->filter($isPayment)->map(fn (CustomerOrderPayment $payment): Money => $payment->amount)->all()),
            'refunds' => Money::sum($payments->reject($isPayment)->map(fn (CustomerOrderPayment $payment): Money => $payment->amount->negate())->all()),
            'rounding' => $net->minus($amounts),
            'net' => $net,
            'count' => $payments->count(),
        ];
    }
}
