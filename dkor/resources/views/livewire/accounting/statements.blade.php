<div class="sm:p-6">
    <div class="mb-6 flex items-center gap-2">
        <flux:heading level="1" size="xl">{{ __('États comptables') }}</flux:heading>
        <flux:tooltip :content="__('Balance de vérification, grand livre d\'un compte et taxes à remettre sur une période, pour un magasin ou l\'ensemble. Les soldes sont en débits moins crédits.')">
            <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
        </flux:tooltip>
    </div>

    <div x-data="{ tab: @entangle('tab').live }">
        <x-tabs class="mb-6" :save-on-switch="false" :tabs="['balance' => __('Balance'), 'account' => __('Compte'), 'taxes' => __('Taxes'), 'closing' => __('Clôture')]" />
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        @if ($tab !== 'closing')
            <flux:input type="date" wire:model.live="from" :label="__('Du')" class="w-[calc(50%-0.375rem)] sm:w-40" />
            <flux:input type="date" wire:model.live="to" :label="__('Au')" class="w-[calc(50%-0.375rem)] sm:w-40" />
            <div class="w-full sm:w-56">
                <flux:select wire:model.live="storeFilter" :label="__('Magasin')">
                    <flux:select.option value="">{{ __('Tous les magasins') }}</flux:select.option>
                    @foreach ($stores as $store)
                        <flux:select.option :value="$store->id">{{ $store->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <flux:button icon="arrow-down-tray" wire:click="exportBalance">{{ __('Balance CSV') }}</flux:button>
            <flux:button icon="arrow-down-tray" wire:click="exportEntries">{{ __('Écritures CSV') }}</flux:button>
            @if ($tab === 'account' && $account)
                <flux:button icon="arrow-down-tray" wire:click="exportAccount">{{ __('Compte CSV') }}</flux:button>
            @elseif ($tab === 'taxes')
                <flux:button icon="arrow-down-tray" wire:click="exportTaxes">{{ __('Taxes CSV') }}</flux:button>
            @endif
        @endif
    </div>

    @if ($closedThrough && $tab !== 'closing')
        <flux:text class="mb-4 text-sm text-zinc-500">{{ __('Grand livre clôturé jusqu\'au :date.', ['date' => $closedThrough->format('Y-m-d')]) }}</flux:text>
    @endif

    @if ($tab === 'balance')
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Compte') }}</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">{{ __('Ouverture') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Débits') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Crédits') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Clôture') }}</flux:table.column>
                    <flux:table.column />
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($balance as $row)
                        <x-table.row-link :key="'balance-'.$row['account']->id" :action="'$wire.showAccount('.$row['account']->id.')'">
                            <flux:table.cell>
                                <flux:link class="cursor-pointer" wire:click="showAccount({{ $row['account']->id }})">{{ $row['account']->code }} — {{ $row['account']->name }}</flux:link>
                            </flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $row['opening']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['debit']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['credit']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="tabular-nums">{{ $row['closing']->format() }}</flux:table.cell>
                        </x-table.row-link>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-12 text-center">
                                <flux:text class="text-zinc-400">{{ __('Aucune écriture.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse

                    @if ($balance->isNotEmpty())
                        <flux:table.row>
                            <flux:table.cell variant="strong">{{ __('Total') }}</flux:table.cell>
                            <flux:table.cell class="max-md:hidden" />
                            <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $totals['debit']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $totals['credit']->format() }}</flux:table.cell>
                            <flux:table.cell />
                            <flux:table.cell />
                        </flux:table.row>
                    @endif
                </flux:table.rows>
            </flux:table>
        </div>
    @elseif ($tab === 'account')
        <div class="mb-4 w-full sm:w-96">
            <flux:select wire:model.live="accountId" :label="__('Compte')">
                <flux:select.option value="">{{ __('Choisir un compte') }}</flux:select.option>
                @foreach ($accounts as $option)
                    <flux:select.option :value="$option->id">{{ $option->code }} — {{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        @if ($accountLedger)
            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                        <flux:table.column>{{ __('Description') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Débit') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Crédit') }}</flux:table.column>
                        <flux:table.column align="end" class="max-sm:hidden">{{ __('Solde') }}</flux:table.column>
                        <flux:table.column />
                    </flux:table.columns>

                    <flux:table.rows>
                        <flux:table.row>
                            <flux:table.cell class="max-sm:hidden tabular-nums">{{ $report->from->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell variant="strong">{{ __('Solde d\'ouverture') }} <span class="font-normal sm:hidden">· {{ $accountLedger['opening']->format() }}</span></flux:table.cell>
                            <flux:table.cell />
                            <flux:table.cell />
                            <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $accountLedger['opening']->format() }}</flux:table.cell>
                            <flux:table.cell />
                        </flux:table.row>

                        @foreach ($accountLedger['lines'] as $row)
                            @php($sourceUrl = $row['line']->entry->sourceUrl())
                            <x-table.row-link :key="'line-'.$row['line']->id" :href="$sourceUrl">
                                <flux:table.cell class="max-sm:hidden tabular-nums">{{ $row['line']->entry->posted_on->format('Y-m-d') }}</flux:table.cell>
                                <flux:table.cell>
                                    <div class="text-xs text-zinc-400 sm:hidden">{{ $row['line']->entry->posted_on->format('Y-m-d') }}</div>
                                    <div class="max-w-80 truncate" title="{{ $row['line']->entry->description }}">
                                        @if ($sourceUrl)
                                            <flux:link :href="$sourceUrl" wire:navigate>{{ $row['line']->entry->description }}</flux:link>
                                        @else
                                            {{ $row['line']->entry->description }}
                                        @endif
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell align="end" class="tabular-nums">{{ $row['line']->debit->isZero() ? '' : $row['line']->debit->format() }}</flux:table.cell>
                                <flux:table.cell align="end" class="tabular-nums">{{ $row['line']->credit->isZero() ? '' : $row['line']->credit->format() }}</flux:table.cell>
                                <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $row['balance']->format() }}</flux:table.cell>
                            </x-table.row-link>
                        @endforeach

                        <flux:table.row>
                            <flux:table.cell class="max-sm:hidden tabular-nums">{{ $report->to->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell variant="strong">{{ __('Solde de clôture') }} <span class="sm:hidden">· {{ $accountLedger['closing']->format() }}</span></flux:table.cell>
                            <flux:table.cell />
                            <flux:table.cell />
                            <flux:table.cell align="end" variant="strong" class="max-sm:hidden tabular-nums">{{ $accountLedger['closing']->format() }}</flux:table.cell>
                            <flux:table.cell />
                        </flux:table.row>
                    </flux:table.rows>
                </flux:table>
            </div>
        @endif
    @elseif ($tab === 'taxes')
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Taxe') }}</flux:table.column>
                    <flux:table.column class="max-md:hidden">{{ __('Numéro d\'inscription') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Perçues') }}</flux:table.column>
                    <flux:table.column align="end" class="max-sm:hidden">{{ __('Payées (CTI/RTI)') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Net à remettre') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($taxes as $name => $tax)
                        <flux:table.row :key="'tax-'.$name">
                            <flux:table.cell variant="strong">{{ $name }}</flux:table.cell>
                            <flux:table.cell class="max-md:hidden">{{ implode(', ', $tax['registrations']) }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $tax['collected']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $tax['paid']->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong">
                                {{ $tax['net']->abs()->format() }}
                                <flux:text class="text-xs text-zinc-400">{{ $tax['net']->isNegative() ? __('à recevoir') : __('à remettre') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-12 text-center">
                                <flux:text class="text-zinc-400">{{ __('Aucune taxe sur la période.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>
    @else
        <div class="max-w-2xl space-y-6">
            <flux:text>
                {{ $closedThrough ? __('Le grand livre est clôturé jusqu\'au :date inclusivement.', ['date' => $closedThrough->format('Y-m-d')]) : __('Aucune période n\'est clôturée.') }}
                {{ __('Un document daté dans une période clôturée reste permis : son écriture est reportée au premier jour ouvert.') }}
            </flux:text>

            @can('ledger.close')
                <form wire:submit="closePeriod" class="flex flex-wrap items-end gap-3">
                    <flux:field>
                        <flux:label>{{ __('Clôturer jusqu\'au') }}</flux:label>
                        <flux:input type="date" wire:model="closeThrough" />
                        <flux:error name="closeThrough" />
                    </flux:field>
                    <flux:button type="submit" variant="primary" icon="lock-closed">{{ __('Clôturer') }}</flux:button>
                </form>

                @if ($closedThrough)
                    <form wire:submit="reopenPeriod" class="flex flex-wrap items-end gap-3">
                        <flux:field>
                            <flux:label>{{ __('Rouvrir à partir du') }}</flux:label>
                            <flux:input type="date" wire:model="reopenFrom" />
                            <flux:error name="reopenFrom" />
                        </flux:field>
                        <flux:button type="submit" icon="lock-open">{{ __('Rouvrir') }}</flux:button>
                    </form>
                @endif
            @endcan

            @if ($closings->isNotEmpty())
                <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Le') }}</flux:table.column>
                            <flux:table.column>{{ __('Clôturé jusqu\'au') }}</flux:table.column>
                            <flux:table.column class="max-sm:hidden">{{ __('Par') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($closings as $closing)
                                <flux:table.row :key="'closing-'.$closing->id">
                                    <flux:table.cell>{{ $closing->created_at?->format('Y-m-d H:i') }}</flux:table.cell>
                                    <flux:table.cell>{{ $closing->closed_through?->format('Y-m-d') ?? __('Tout ouvert') }}</flux:table.cell>
                                    <flux:table.cell class="max-sm:hidden">{{ $closing->user ? $closing->user->firstname.' '.$closing->user->lastname : '' }}</flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>
            @endif
        </div>
    @endif
</div>
