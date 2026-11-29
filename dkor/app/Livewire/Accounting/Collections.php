<?php

namespace App\Livewire\Accounting;

use App\Concerns\FiltersReportByStore;
use App\Support\CollectionsReport;
use App\Support\CsvDownload;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Encaissements (#175) : les paiements reçus et les remboursements des clients, par jour et par mode de paiement, pour
 * concilier les dépôts des processeurs et la caisse. Rien n'est chargé avant qu'une période soit choisie (#163).
 */
class Collections extends Component
{
    use FiltersReportByStore;

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url(as: 'store')]
    public string $storeFilter = '';

    public function hasPeriod(): bool
    {
        return $this->validDate($this->from) !== null && $this->validDate($this->to) !== null && $this->from <= $this->to;
    }

    public function export(): ?StreamedResponse
    {
        if (! $this->hasPeriod()) {
            return null;
        }

        $rows = $this->report()->rows()->map(fn (array $row): array => [
            $row['date']->toDateString(),
            $row['method']->name,
            $row['count'],
            CsvDownload::decimal($row['payments']),
            CsvDownload::decimal($row['refunds']),
            CsvDownload::decimal($row['rounding']),
            CsvDownload::decimal($row['net']),
        ])->values()->all();

        return CsvDownload::make(
            'encaissements_'.$this->from.'_'.$this->to.'.csv',
            [__('Date'), __('Mode'), __('Transactions'), __('Paiements'), __('Remboursements'), __('Arrondi'), __('Net')],
            $rows,
        );
    }

    private function report(): CollectionsReport
    {
        return new CollectionsReport(CarbonImmutable::parse($this->from), CarbonImmutable::parse($this->to), $this->reportStoreId());
    }

    private function validDate(string $value): ?string
    {
        return Carbon::canBeCreatedFromFormat($value, 'Y-m-d') ? $value : null;
    }

    public function render(): View
    {
        $report = $this->hasPeriod() ? $this->report() : null;
        $rows = $report?->rows() ?? collect();

        return view('livewire.accounting.collections', [
            'rows' => $rows,
            'totals' => $report?->totals($rows),
            'stores' => $this->filterableStores(),
        ])->layout('layouts.app', ['title' => __('Encaissements')]);
    }
}
