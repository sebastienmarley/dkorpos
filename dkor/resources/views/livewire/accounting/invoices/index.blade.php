<div class="sm:p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-center gap-2">
            <flux:heading level="1" size="xl">{{ __('Facturation fournisseurs') }}</flux:heading>
            <flux:tooltip :content="__('Cherchez une réception de produits ou une commande de services par son numéro, son bon de commande ou son quote #, puis ouvrez sa facturation.')">
                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
            </flux:tooltip>
        </div>

        @can('invoices.create')
            <flux:button variant="primary" icon="plus" :href="route('accounting.invoices.create')" wire:navigate>{{ __('Nouvelle facture') }}</flux:button>
        @endcan
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-4">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" autocomplete="off" class="min-w-64 flex-1" placeholder="{{ __('N° de réception (RC-…), bon de commande (CF-…) ou quote #') }}" />
        <flux:checkbox wire:model.live="includeInvoiced" :label="__('Inclure les facturées')" />
    </div>

    @if ($rows->isNotEmpty())
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table :paginate="$rows">
                <flux:table.columns>
                    <flux:table.column>{{ __('Document') }}</flux:table.column>
                    <flux:table.column class="max-md:hidden">{{ __('Type') }}</flux:table.column>
                    <flux:table.column class="max-sm:hidden">{{ __('Fournisseur') }}</flux:table.column>
                    <flux:table.column class="max-lg:hidden">{{ __('Bons de commande') }}</flux:table.column>
                    <flux:table.column class="max-lg:hidden">{{ __('Quote #') }}</flux:table.column>
                    <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">{{ __('Unités') }}</flux:table.column>
                    <flux:table.column>{{ __('Facturation') }}</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rows as $row)
                        <x-table.row-link :key="$row['key']" :href="$row['url']">
                            <flux:table.cell variant="strong">
                                <flux:link :href="$row['url']" wire:navigate>{{ $row['number'] }}</flux:link>
                                <div class="max-w-40 truncate text-xs font-normal text-zinc-400 sm:hidden">{{ $row['supplier'] }} · {{ $row['date']->format('Y-m-d') }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="max-md:hidden">{{ $row['kind'] }}</flux:table.cell>
                            <flux:table.cell class="max-sm:hidden">
                                <div class="max-w-32 truncate lg:max-w-44" title="{{ $row['supplier'] }}">{{ $row['supplier'] }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="max-lg:hidden">{{ $row['orders'] }}</flux:table.cell>
                            <flux:table.cell class="max-lg:hidden">{{ $row['quotes'] ?: '—' }}</flux:table.cell>
                            <flux:table.cell class="max-sm:hidden tabular-nums">{{ $row['date']->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $row['units'] ?: '—' }}</flux:table.cell>
                            <flux:table.cell>
                                @if ($row['invoice'])
                                    <flux:badge color="green" size="sm">{{ __('Facturée') }}<span class="max-sm:hidden"> · {{ $row['invoice']->invoice_number }}</span></flux:badge>
                                    @if ($row['invoice']->isCreditPending())
                                        <flux:badge color="amber" size="sm" class="ms-1">{{ __('Crédit en attente : :amount', ['amount' => $row['invoice']->credit_requested->format()]) }}</flux:badge>
                                    @endif
                                @else
                                    <flux:badge color="amber" size="sm">{{ __('À facturer') }}</flux:badge>
                                @endif
                            </flux:table.cell>
                        </x-table.row-link>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="mt-3">
            <flux:text class="text-sm text-zinc-400">{{ trans_choice(':count document|:count documents', $rows->total()) }}</flux:text>
        </div>
    @else
        <div class="flex flex-col items-center gap-2 py-12 text-center">
            <flux:icon name="document-text" class="h-8 w-8 text-zinc-300" />
            <flux:text class="text-zinc-400">
                {{ filled($search) ? __('Rien à facturer ne correspond à cette recherche.') : __('Rien à facturer.') }}
            </flux:text>
        </div>
    @endif
</div>
