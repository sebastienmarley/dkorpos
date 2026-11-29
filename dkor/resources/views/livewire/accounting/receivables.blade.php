<div class="sm:p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <flux:heading level="1" size="xl">{{ __('Comptes clients') }}</flux:heading>
            <flux:tooltip :content="__('Par client : ce qu\'il doit (ventes remises non payées), ses dépôts (payé, pas encore remis) et le crédit à son compte, lus au grand livre. Net positif : le client doit; négatif : le magasin lui doit.')">
                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
            </flux:tooltip>
        </div>

        <flux:button icon="arrow-down-tray" wire:click="export">{{ __('Exporter CSV') }}</flux:button>
    </div>

    <div class="mb-4 flex flex-wrap gap-3">
        <div class="min-w-64 flex-1">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" autocomplete="off" :placeholder="__('Nom du client…')" />
        </div>

        @if ($stores->isNotEmpty())
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="storeFilter">
                    <flux:select.option value="">{{ __('Tous les magasins') }}</flux:select.option>
                    @foreach ($stores as $store)
                        <flux:select.option :value="$store->id">{{ $store->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    {{-- Totaux : égaux au solde de chaque compte au grand livre --}}
    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            'receivable' => __('Dû (comptes clients)'),
            'deposits' => __('Dépôts de clients'),
            'credits' => __('Crédits de clients'),
            'net' => __('Net'),
        ] as $key => $label)
            <div class="rounded-xl border border-zinc-200 bg-white px-4 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                <flux:text class="text-xs text-zinc-500">{{ $label }}</flux:text>
                <div class="mt-1 font-semibold tabular-nums">{{ $totals['total'][$key]->format() }}</div>
            </div>
        @endforeach
    </div>

    @unless ($totals['unassigned']['net']->isZero() && $totals['unassigned']['receivable']->isZero() && $totals['unassigned']['deposits']->isZero())
        <flux:text class="mb-4 text-sm text-zinc-500">
            {{ __('Les totaux comprennent des écritures sans client (écritures manuelles) : dû :receivable, dépôts :deposits, crédits :credits.', [
                'receivable' => $totals['unassigned']['receivable']->format(),
                'deposits' => $totals['unassigned']['deposits']->format(),
                'credits' => $totals['unassigned']['credits']->format(),
            ]) }}
        </flux:text>
    @endunless

    @if ($customers->isNotEmpty())
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table :paginate="$customers">
                <flux:table.columns>
                    <flux:table.column>{{ __('Client') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Dû') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Dépôts') }}</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">{{ __('Crédit au compte') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Net') }}</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($customers as $row)
                        <x-table.row-link :key="'customer-'.$row['customer_id']" :action="'$wire.openCustomer('.$row['customer_id'].')'">
                            <flux:table.cell variant="strong">
                                <div class="max-w-48 truncate lg:max-w-72" title="{{ $row['name'] }}">{{ $row['name'] }}</div>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['balances']['receivable']->isZero() ? '' : $row['balances']['receivable']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['balances']['deposits']->isZero() ? '' : $row['balances']['deposits']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $row['balances']['credits']->isZero() ? '' : $row['balances']['credits']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong" :class="$row['balances']['net']->isPositive() ? 'tabular-nums text-amber-600 dark:text-amber-400' : 'tabular-nums'">{{ $row['balances']['net']->format() }}</flux:table.cell>
                        </x-table.row-link>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="mt-3">
            <flux:text class="text-sm text-zinc-400">{{ trans_choice(':count client|:count clients', $customers->total()) }}</flux:text>
        </div>
    @else
        <div class="flex flex-col items-center gap-2 py-12 text-center">
            <flux:icon name="scale" class="h-8 w-8 text-zinc-300" />
            <flux:text class="text-zinc-400">{{ filled($search) ? __('Aucun client avec un solde ne correspond à cette recherche.') : __('Aucun client n\'a de solde.') }}</flux:text>
        </div>
    @endif

    {{-- Détail d'un client --}}
    <flux:modal wire:model="showCustomer" flyout class="w-full max-w-2xl">
        @if ($detailCustomer)
            <div class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $detailCustomer->lastname }}, {{ $detailCustomer->firstname }}</flux:heading>
                    <flux:text class="text-sm text-zinc-500">
                        {{ __('Dû :receivable · Dépôts :deposits · Crédit au compte :credits', [
                            'receivable' => $detailBalances['receivable']->format(),
                            'deposits' => $detailBalances['deposits']->format(),
                            'credits' => $detailBalances['credits']->format(),
                        ]) }}
                    </flux:text>
                </div>

                @if ($detailOrders->isNotEmpty())
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Commande') }}</flux:table.column>
                            <flux:table.column align="end" class="max-sm:hidden">{{ __('Total') }}</flux:table.column>
                            <flux:table.column align="end" class="max-sm:hidden">{{ __('Payé') }}</flux:table.column>
                            <flux:table.column align="end" class="max-md:hidden">{{ __('Remis') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Dû') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Dépôt') }}</flux:table.column>
                            <flux:table.column />
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($detailOrders as $detail)
                                <x-table.row-link :key="'order-'.$detail['order']->id" :href="route('customer-orders.show', $detail['order'])">
                                    <flux:table.cell>
                                        <flux:link :href="route('customer-orders.show', $detail['order'])" wire:navigate>#{{ $detail['order']->id }}</flux:link>
                                        <flux:badge :color="$detail['order']->status->color()" size="sm" class="ms-1">{{ $detail['order']->status->label() }}</flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $detail['order']->total->format() }}</flux:table.cell>
                                    <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $detail['order']->amount_paid->format() }}</flux:table.cell>
                                    <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $detail['recognized']->format() }}</flux:table.cell>
                                    <flux:table.cell align="end" class="tabular-nums">{{ $detail['balances']['receivable']->isZero() ? '' : $detail['balances']['receivable']->format() }}</flux:table.cell>
                                    <flux:table.cell align="end" class="tabular-nums">{{ $detail['balances']['deposits']->isZero() ? '' : $detail['balances']['deposits']->format() }}</flux:table.cell>
                                </x-table.row-link>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @else
                    <flux:text class="text-sm text-zinc-400">{{ __('Aucune commande avec un dû ou un dépôt : le solde est un crédit au compte.') }}</flux:text>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
