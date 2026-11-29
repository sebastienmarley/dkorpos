<div class="sm:p-6" x-data="{ tab: @entangle('tab') }">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <flux:heading level="1" size="xl">{{ __('Grand livre') }}</flux:heading>
            <flux:tooltip :content="__('Écritures équilibrées, passées par les documents (réceptions, factures, paiements, ventes, ajustements d\'inventaire). Une écriture ne se modifie pas : une correction passe une écriture inverse.')">
                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
            </flux:tooltip>
        </div>

        @can('ledger.edit')
            <flux:button variant="primary" icon="plus" wire:click="createAccount" x-show="tab === 'accounts'" x-cloak>{{ __('Ajouter un compte') }}</flux:button>
        @endcan
    </div>

    <div>
        <x-tabs class="mb-6" :save-on-switch="false" :tabs="['entries' => __('Écritures'), 'accounts' => __('Plan comptable')]" />

        {{-- Écritures --}}
        <div x-show="tab === 'entries'" x-cloak>
            <div class="mb-4 flex flex-wrap gap-3">
                <div class="w-full sm:w-72">
                    <flux:select wire:model.live="accountFilter">
                        <flux:select.option value="">{{ __('Tous les comptes') }}</flux:select.option>
                        @foreach ($accounts as $account)
                            <flux:select.option :value="$account->id">{{ $account->code }} — {{ $account->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>

                <div class="w-full sm:w-56">
                    <flux:select wire:model.live="periodFilter">
                        <flux:select.option value="">{{ __('Choisir une période…') }}</flux:select.option>
                        @foreach ($this->periodOptions() as $value => $label)
                            <flux:select.option :value="$value">{{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </div>

            @if ($entries->isNotEmpty())
                <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <flux:table :paginate="$entries">
                        <flux:table.columns>
                            <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                            <flux:table.column class="max-sm:hidden">{{ __('Description') }}</flux:table.column>
                            <flux:table.column>{{ __('Compte') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Débit') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Crédit') }}</flux:table.column>
                            <flux:table.column class="max-lg:hidden">{{ __('Par') }}</flux:table.column>
                            <flux:table.column />
                        </flux:table.columns>

                        <flux:table.rows>
                            @foreach ($entries as $entry)
                                @php($sourceUrl = $entry->sourceUrl())
                                @foreach ($entry->lines as $line)
                                    <x-table.row-link :key="$entry->id.'-'.$line->id" :href="$sourceUrl" :chevron="$loop->first" :class="$loop->first && ! $loop->parent->first ? 'border-t-2 border-zinc-200 dark:border-zinc-700' : ''">
                                        <flux:table.cell class="max-sm:hidden tabular-nums">{{ $loop->first ? $entry->posted_on->format('Y-m-d') : '' }}</flux:table.cell>
                                        <flux:table.cell class="max-sm:hidden">
                                            @if ($loop->first)
                                                <div class="max-w-72 truncate" title="{{ $entry->description }}">{{ $entry->description }}</div>
                                                @if ($entry->reference instanceof \App\Models\InventoryAdjustment)
                                                    <flux:text class="text-xs text-zinc-400">{{ $entry->reference->note }}</flux:text>
                                                @endif
                                            @endif
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            @if ($loop->first)
                                                <div class="text-xs text-zinc-400 sm:hidden">{{ $entry->posted_on->format('Y-m-d') }} · {{ $entry->description }}</div>
                                            @endif
                                            {{ $line->account->code }} — {{ $line->account->name }}
                                        </flux:table.cell>
                                        <flux:table.cell align="end" class="tabular-nums">{{ $line->debit->isZero() ? '' : $line->debit->format() }}</flux:table.cell>
                                        <flux:table.cell align="end" class="tabular-nums">{{ $line->credit->isZero() ? '' : $line->credit->format() }}</flux:table.cell>
                                        <flux:table.cell class="max-lg:hidden">{{ $loop->first && $entry->user ? $entry->user->firstname.' '.$entry->user->lastname : '' }}</flux:table.cell>
                                    </x-table.row-link>
                                @endforeach
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                </div>

                <div class="mt-3">
                    <flux:text class="text-sm text-zinc-400">{{ trans_choice(':count écriture|:count écritures', $entries->total()) }}</flux:text>
                </div>
            @elseif ($hasSearchCriteria)
                <div class="flex flex-col items-center gap-2 py-12 text-center">
                    <flux:icon name="book-open" class="h-8 w-8 text-zinc-300" />
                    <flux:text class="text-zinc-400">{{ __('Aucune écriture pour ces critères.') }}</flux:text>
                </div>
            @endif
        </div>

        {{-- Plan comptable --}}
        <div x-show="tab === 'accounts'" x-cloak>
            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>{{ __('Code') }}</flux:table.column>
                        <flux:table.column>{{ __('Nom') }}</flux:table.column>
                        <flux:table.column class="max-sm:hidden">{{ __('Type') }}</flux:table.column>
                        <flux:table.column />
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($accounts as $account)
                            <x-table.row-link :key="'account-'.$account->id" :action="auth()->user()->can('ledger.edit') ? '$wire.editAccount('.$account->id.')' : null">
                                <flux:table.cell variant="strong" class="tabular-nums">{{ $account->code }}</flux:table.cell>
                                <flux:table.cell>
                                    {{ $account->name }}
                                    @if ($account->isSystem())
                                        <flux:badge size="sm" color="zinc" class="ms-1">{{ __('Système') }}</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="max-sm:hidden">{{ $account->type->label() }}</flux:table.cell>
                            </x-table.row-link>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </div>
        </div>
    </div>

    <flux:modal wire:model="showAccount" class="w-full max-w-md">
        <form wire:submit="saveAccount" class="space-y-4">
            <div class="flex items-center gap-2">
                <flux:heading>{{ $editingAccountId ? __('Modifier le compte') : __('Nouveau compte') }}</flux:heading>
                <flux:tooltip :content="$editingAccountId ? __('Le code et le nom suivent votre plan comptable; le rôle du compte dans l\'application ne change pas.') : __('Un compte ajouté sert aux écritures manuelles (frais bancaires, salaires…). Son type ne change plus ensuite.')">
                    <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
                </flux:tooltip>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input wire:model="code" :label="__('Code')" required />
                <flux:input wire:model="name" :label="__('Nom')" class="sm:col-span-2" required />
            </div>

            @unless ($editingAccountId)
                <flux:select wire:model="type" :label="__('Type')">
                    @foreach ($types as $accountType)
                        <flux:select.option :value="$accountType->value">{{ $accountType->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endunless

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showAccount', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Enregistrer') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
