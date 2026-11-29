<?php

namespace App\Support;

use App\Models\CustomerOrder;
use App\Models\CustomerOrderPayment;
use App\Models\LedgerAccount;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Comptes clients (#175, ADR 0016) : ce que chaque client doit (Comptes clients), a déposé (Dépôts de clients) et a
 * au crédit de son compte (Crédits de clients), lu dans le grand livre. Une écriture est rattachée à son client par
 * sa référence : la commande (ventes) ou le paiement de la commande (paiements, remboursements, crédits). Les
 * écritures sans client (ex. une écriture manuelle à ces comptes) sont totalisées à part, pour que les totaux égalent
 * le solde de chaque compte.
 *
 * @phpstan-type Balances array{receivable: Money, deposits: Money, credits: Money, net: Money}
 */
class ReceivablesReport
{
    public const PER_PAGE = 25;

    /**
     * @param  int|null  $storeId  Magasin de l'écriture (celui de la commande); null pour tous les magasins.
     */
    public function __construct(public readonly ?int $storeId = null) {}

    /**
     * Clients avec un solde non nul à l'un des trois comptes, les plus grands montants dus d'abord.
     *
     * @return LengthAwarePaginator<int, array{customer_id: int, name: string, balances: Balances}>
     */
    public function customers(string $search = '', int $page = 1): LengthAwarePaginator
    {
        return $this->customersQuery($search)
            ->paginate(self::PER_PAGE, page: $page)
            ->through(fn (stdClass $row): array => $this->customerRow($row));
    }

    /**
     * Tous les clients avec un solde, pour l'export.
     *
     * @return Collection<int, array{customer_id: int, name: string, balances: Balances}>
     */
    public function allCustomers(string $search = ''): Collection
    {
        return $this->customersQuery($search)->get()->map(fn (stdClass $row): array => $this->customerRow($row));
    }

    private function customersQuery(string $search): Builder
    {
        $byCustomer = $this->balancesQuery()->addSelect('o.customer_id')->whereNotNull('o.customer_id')->groupBy('o.customer_id');
        $term = trim($search);

        return DB::query()
            ->fromSub($byCustomer, 'b')
            ->join('customers as c', 'c.id', '=', 'b.customer_id')
            ->where(fn (Builder $query) => $query->where('b.receivable', '!=', 0)->orWhere('b.deposits', '!=', 0)->orWhere('b.credits', '!=', 0))
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->whereLike('c.firstname', '%'.$term.'%')
                ->orWhereLike('c.lastname', '%'.$term.'%')
                ->orWhereLike('c.search_name', '%'.$term.'%')))
            ->select(['b.*', 'c.firstname', 'c.lastname'])
            ->orderByDesc('b.receivable')
            ->orderByDesc('b.deposits')
            ->orderBy('c.lastname');
    }

    /**
     * @return array{customer_id: int, name: string, balances: Balances}
     */
    private function customerRow(stdClass $row): array
    {
        return [
            'customer_id' => (int) $row->customer_id,
            'name' => trim($row->lastname.', '.$row->firstname, ', '),
            'balances' => $this->balances($row),
        ];
    }

    /**
     * Totaux des trois comptes, clients et écritures sans client compris : ils égalent le solde de chaque compte au
     * grand livre (pour le magasin choisi).
     *
     * @return array{total: Balances, unassigned: Balances}
     */
    public function totals(): array
    {
        return [
            'total' => $this->balances($this->balancesQuery()->first()),
            'unassigned' => $this->balances($this->balancesQuery()->whereNull('o.customer_id')->first()),
        ];
    }

    /**
     * Soldes d'un client aux trois comptes.
     *
     * @return Balances
     */
    public function balancesFor(int $customerId): array
    {
        return $this->balances($this->balancesQuery()->where('o.customer_id', $customerId)->first());
    }

    /**
     * Commandes d'un client qui ont un montant dû ou un dépôt, avec ce qu'elles ont payé et remis. Le crédit au compte
     * appartient au client, pas à une commande : il n'est donné qu'au total du client.
     *
     * @return Collection<int, array{order: CustomerOrder, recognized: Money, balances: Balances}>
     */
    public function ordersFor(int $customerId): Collection
    {
        $rows = DB::query()
            ->fromSub($this->balancesQuery()->addSelect('o.id as order_id')->where('o.customer_id', $customerId)->groupBy('o.id'), 'b')
            ->where(fn (Builder $query) => $query->where('b.receivable', '!=', 0)->orWhere('b.deposits', '!=', 0))
            ->get()
            ->keyBy('order_id');

        return CustomerOrder::query()
            ->whereKey($rows->keys()->all())
            ->latest('id')
            ->get()
            ->map(fn (CustomerOrder $order): array => [
                'order' => $order,
                'recognized' => $order->recognizedSales(),
                'balances' => $this->balances($rows->get($order->id)),
            ]);
    }

    /**
     * Sommes des trois comptes sur les lignes du grand livre, chaque ligne rattachée à la commande de sa référence.
     * Comptes clients en débits moins crédits; Dépôts et Crédits de clients en crédits moins débits.
     */
    private function balancesQuery(): Builder
    {
        $receivable = LedgerAccount::forKey(LedgerAccount::ACCOUNTS_RECEIVABLE)->id;
        $deposits = LedgerAccount::forKey(LedgerAccount::CUSTOMER_DEPOSITS)->id;
        $credits = LedgerAccount::forKey(LedgerAccount::CUSTOMER_CREDITS)->id;
        $orderMorph = (new CustomerOrder)->getMorphClass();

        return DB::table('ledger_entry_lines as l')
            ->join('ledger_entries as e', 'e.id', '=', 'l.ledger_entry_id')
            ->leftJoin('customer_order_payments as p', function (JoinClause $join): void {
                $join->on('p.id', '=', 'e.reference_id')->where('e.reference_type', (new CustomerOrderPayment)->getMorphClass());
            })
            ->leftJoin('customer_orders as o', function (JoinClause $join) use ($orderMorph): void {
                $join->whereRaw('o.id = coalesce(p.customer_order_id, case when e.reference_type = ? then e.reference_id end)', [$orderMorph]);
            })
            ->whereIn('l.ledger_account_id', [$receivable, $deposits, $credits])
            ->when($this->storeId !== null, fn (Builder $query) => $query->where('e.store_id', $this->storeId))
            ->selectRaw('coalesce(sum(case when l.ledger_account_id = ? then l.debit - l.credit else 0 end), 0) as receivable', [$receivable])
            ->selectRaw('coalesce(sum(case when l.ledger_account_id = ? then l.credit - l.debit else 0 end), 0) as deposits', [$deposits])
            ->selectRaw('coalesce(sum(case when l.ledger_account_id = ? then l.credit - l.debit else 0 end), 0) as credits', [$credits]);
    }

    /**
     * @return Balances
     */
    private function balances(?object $row): array
    {
        $receivable = Money::of((int) ($row->receivable ?? 0));
        $deposits = Money::of((int) ($row->deposits ?? 0));
        $credits = Money::of((int) ($row->credits ?? 0));

        return [
            'receivable' => $receivable,
            'deposits' => $deposits,
            'credits' => $credits,
            'net' => $receivable->minus($deposits)->minus($credits),
        ];
    }
}
