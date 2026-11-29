<div class="sm:p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <flux:heading level="1" size="xl">{{ __('Encaissements') }}</flux:heading>
            <flux:tooltip :content="__('Paiements reçus et remboursements des clients, par jour et par mode de paiement, à la date réelle du paiement. Le net est ce qui est entré au compte du mode, arrondi au comptant compris : il se concilie avec les dépôts du processeur ou la caisse.')">
                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
            </flux:tooltip>
        </div>

        @if ($totals)
            <flux:button icon="arrow-down-tray" wire:click="export">{{ __('Exporter CSV') }}</flux:button>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <flux:input type="date" wire:model.live="from" :label="__('Du')" class="w-[calc(50%-0.375rem)] sm:w-40" />
        <flux:input type="date" wire:model.live="to" :label="__('Au')" class="w-[calc(50%-0.375rem)] sm:w-40" />
        @if ($stores->isNotEmpty())
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="storeFilter" :label="__('Magasin')">
                    <flux:select.option value="">{{ __('Tous les magasins') }}</flux:select.option>
                    @foreach ($stores as $store)
                        <flux:select.option :value="$store->id">{{ $store->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    @if (! $totals)
        <div class="flex flex-col items-center gap-2 py-12 text-center">
            <flux:icon name="building-library" class="h-8 w-8 text-zinc-300" />
            <flux:text class="text-zinc-400">{{ __('Choisissez une période pour voir les encaissements.') }}</flux:text>
        </div>
    @elseif ($rows->isEmpty())
        <div class="flex flex-col items-center gap-2 py-12 text-center">
            <flux:icon name="building-library" class="h-8 w-8 text-zinc-300" />
            <flux:text class="text-zinc-400">{{ __('Aucun paiement reçu sur cette période.') }}</flux:text>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Date') }}</flux:table.column>
                    <flux:table.column>{{ __('Mode') }}</flux:table.column>
                    <flux:table.column align="end" class="max-lg:hidden">{{ __('Transactions') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Paiements') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Remboursements') }}</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">{{ __('Arrondi') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Net') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($rows as $row)
                        <flux:table.row :key="$row['date']->toDateString().'-'.$row['method']->id">
                            <flux:table.cell class="tabular-nums whitespace-nowrap">{{ $row['date']->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell>{{ $row['method']->name }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-lg:hidden tabular-nums">{{ $row['count'] }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['payments']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['refunds']->isZero() ? '' : $row['refunds']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $row['rounding']->isZero() ? '' : $row['rounding']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="tabular-nums">{{ $row['net']->format() }}</flux:table.cell>
                        </flux:table.row>
                    @endforeach

                    <flux:table.row class="bg-zinc-50 dark:bg-zinc-800/50">
                        <flux:table.cell variant="strong" colspan="2">{{ __('Total') }}</flux:table.cell>
                        <flux:table.cell align="end" class="max-lg:hidden tabular-nums">{{ $rows->sum('count') }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $totals['payments']->format() }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $totals['refunds']->format() }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong" class="max-md:hidden tabular-nums">{{ $totals['rounding']->format() }}</flux:table.cell>
                        <flux:table.cell align="end" variant="strong" class="tabular-nums">{{ $totals['net']->format() }}</flux:table.cell>
                    </flux:table.row>
                </flux:table.rows>
            </flux:table>
        </div>
    @endif
</div>
