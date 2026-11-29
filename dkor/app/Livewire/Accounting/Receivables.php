<?php

namespace App\Livewire\Accounting;

use App\Concerns\FiltersReportByStore;
use App\Models\customer;
use App\Support\CsvDownload;
use App\Support\ReceivablesReport;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comptes clients (#175) : par client, le montant dû, les dépôts et le crédit au compte, lus au grand livre; le détail
 * d'un client donne ses commandes qui ont un dû ou un dépôt.
 */
class Receivables extends Component
{
    use FiltersReportByStore;
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url(as: 'store')]
    public string $storeFilter = '';

    public bool $showCustomer = false;

    public ?int $customerId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStoreFilter(): void
    {
        $this->resetPage();
    }

    public function openCustomer(int $customerId): void
    {
        $this->customerId = $customerId;
        $this->showCustomer = true;
    }

    public function export(): StreamedResponse
    {
        $rows = $this->report()->allCustomers($this->search)->map(fn (array $row): array => [
            $row['name'],
            CsvDownload::decimal($row['balances']['receivable']),
            CsvDownload::decimal($row['balances']['deposits']),
            CsvDownload::decimal($row['balances']['credits']),
            CsvDownload::decimal($row['balances']['net']),
        ])->values()->all();

        return CsvDownload::make(
            'comptes-clients_'.today()->toDateString().'.csv',
            [__('Client'), __('Dû'), __('Dépôts'), __('Crédit au compte'), __('Net')],
            $rows,
        );
    }

    private function report(): ReceivablesReport
    {
        return new ReceivablesReport($this->reportStoreId());
    }

    public function render(): View
    {
        $report = $this->report();

        return view('livewire.accounting.receivables', [
            'customers' => $report->customers($this->search, $this->getPage()),
            'totals' => $report->totals(),
            'stores' => $this->filterableStores(),
            'detailCustomer' => $this->showCustomer && $this->customerId ? customer::query()->find($this->customerId) : null,
            'detailOrders' => $this->showCustomer && $this->customerId ? $report->ordersFor($this->customerId) : collect(),
            'detailBalances' => $this->showCustomer && $this->customerId ? $report->balancesFor($this->customerId) : null,
        ])->layout('layouts.app', ['title' => __('Comptes clients')]);
    }
}
