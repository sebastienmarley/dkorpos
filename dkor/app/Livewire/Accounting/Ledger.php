<?php

namespace App\Livewire\Accounting;

use App\Enums\LedgerAccountType;
use App\Models\InventoryAdjustment;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Grand livre (ADR 0011), en deux onglets (#174) : les écritures, qui ne se chargent qu'une fois un compte ou une
 * période choisi, chacune menant à son document; et le plan comptable, dont le comptable ajuste le code et le nom. Il
 * peut ajouter ses propres comptes (frais bancaires, salaires…) pour les écritures manuelles (ADR 0016).
 */
class Ledger extends Component
{
    use WithPagination;

    /** Période qui retient toutes les écritures, à distinguer de la période pas encore choisie. */
    public const ALL = 'all';

    /** @var list<string> */
    public const PERIODS = ['this_month', 'last_month', 'last_3_months', 'this_year', self::ALL];

    #[Url]
    public string $tab = 'entries';

    #[Url(as: 'account')]
    public string $accountFilter = '';

    #[Url(as: 'period')]
    public string $periodFilter = '';

    public bool $showAccount = false;

    public ?int $editingAccountId = null;

    public string $code = '';

    public string $name = '';

    public string $type = '';

    public function mount(): void
    {
        if (! in_array($this->tab, ['entries', 'accounts'], true)) {
            $this->tab = 'entries';
        }
    }

    public function updatedAccountFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPeriodFilter(): void
    {
        $this->resetPage();
    }

    public function createAccount(): void
    {
        $this->authorize('ledger.edit');

        $this->editingAccountId = null;
        $this->code = '';
        $this->name = '';
        $this->type = LedgerAccountType::Expense->value;
        $this->resetValidation();
        $this->showAccount = true;
    }

    public function editAccount(LedgerAccount $account): void
    {
        $this->authorize('ledger.edit');

        $this->editingAccountId = $account->id;
        $this->code = $account->code;
        $this->name = $account->name;
        $this->resetValidation();
        $this->showAccount = true;
    }

    public function saveAccount(): void
    {
        $this->authorize('ledger.edit');

        $account = $this->editingAccountId !== null ? LedgerAccount::findOrFail($this->editingAccountId) : null;

        $this->code = trim($this->code);
        $this->name = trim($this->name);

        $validated = $this->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('ledger_accounts', 'code')->ignore($account?->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => [$account === null ? 'required' : 'nullable', Rule::enum(LedgerAccountType::class)],
        ]);

        if ($account !== null) {
            $account->update(['code' => $validated['code'], 'name' => $validated['name']]);
        } else {
            LedgerAccount::create($validated);
        }

        $this->showAccount = false;

        Flux::toast(text: $account !== null ? __('Compte modifié.') : __('Compte ajouté.'), variant: 'success');
    }

    /**
     * Les écritures ne se chargent qu'une fois un compte ou une période choisi (#163).
     */
    public function hasSearchCriteria(): bool
    {
        return filled($this->accountFilter) || in_array($this->periodFilter, self::PERIODS, true);
    }

    /**
     * Libellés des périodes offertes.
     *
     * @return array<string, string>
     */
    public function periodOptions(): array
    {
        return [
            'this_month' => (string) __('Ce mois-ci'),
            'last_month' => (string) __('Le mois dernier'),
            'last_3_months' => (string) __('Les 3 derniers mois'),
            'this_year' => (string) __('Cette année'),
            self::ALL => (string) __('Toutes les périodes'),
        ];
    }

    /**
     * Dates de début et de fin de la période choisie; null pour toutes les périodes ou aucune.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    private function periodRange(): ?array
    {
        $today = CarbonImmutable::today();

        return match ($this->periodFilter) {
            'this_month' => [$today->startOfMonth(), $today->endOfMonth()],
            'last_month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'last_3_months' => [$today->subMonthsNoOverflow(2)->startOfMonth(), $today->endOfMonth()],
            'this_year' => [$today->startOfYear(), $today->endOfYear()],
            default => null,
        };
    }

    /**
     * @return LengthAwarePaginator<int, LedgerEntry>
     */
    private function entries(): LengthAwarePaginator
    {
        if (! $this->hasSearchCriteria()) {
            return new LengthAwarePaginator([], 0, 15);
        }

        $range = $this->periodRange();

        return LedgerEntry::query()
            ->with([
                'lines.account', 'user',
                'reference' => fn (Relation $relation) => $relation instanceof MorphTo
                    ? $relation->morphWith([InventoryAdjustment::class => ['product']])
                    : $relation,
            ])
            ->when(filled($this->accountFilter), fn (Builder $query) => $query->whereHas('lines', fn (Builder $lines) => $lines->where('ledger_account_id', $this->accountFilter)))
            ->when($range !== null, fn (Builder $query) => $query->whereBetween('posted_on', [$range[0]->toDateString(), $range[1]->toDateString()]))
            ->latest('posted_on')
            ->latest('id')
            ->paginate(15);
    }

    public function render(): View
    {
        return view('livewire.accounting.ledger', [
            'entries' => $this->entries(),
            'hasSearchCriteria' => $this->hasSearchCriteria(),
            'accounts' => LedgerAccount::query()->orderBy('code')->get(),
            'types' => LedgerAccountType::cases(),
        ])->layout('layouts.app', ['title' => __('Grand livre')]);
    }
}
