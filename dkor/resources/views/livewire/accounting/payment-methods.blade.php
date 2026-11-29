<div class="sm:p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <flux:heading level="1" size="xl">{{ __('Modes de paiement') }}</flux:heading>
            <flux:tooltip :content="__('Modes de paiement acceptés des clients')">
                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
            </flux:tooltip>
        </div>
        @can('payment_methods.create')
            <flux:button variant="primary" icon="plus" wire:click="openCreate">
                {{ __('Ajouter') }}
            </flux:button>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nom') }}</flux:table.column>
                <flux:table.column>{{ __('Compte au grand livre') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($paymentMethods as $paymentMethod)
                    <flux:table.row :key="$paymentMethod->id" @class(['opacity-50' => ! $paymentMethod->is_active])>
                        <flux:table.cell variant="strong">
                            {{ $paymentMethod->name }}
                            @unless ($paymentMethod->is_active)
                                <flux:badge size="sm" class="ms-2">{{ __('Inactif') }}</flux:badge>
                            @endunless
                            @if ($paymentMethod->isSystem())
                                <flux:badge size="sm" color="zinc" icon="lock-closed" class="ms-2">{{ __('Géré par le système') }}</flux:badge>
                            @endif
                            @if ($paymentMethod->is_usable_on_delivery)
                                <flux:badge size="sm" color="sky" icon="truck" class="ms-2">{{ __('Utilisable à la livraison') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell class="text-zinc-500">
                            {{ $paymentMethod->ledgerAccount ? $paymentMethod->ledgerAccount->code.' — '.$paymentMethod->ledgerAccount->name : __('Encaisse CAD (par défaut)') }}
                        </flux:table.cell>
                        <flux:table.cell class="text-right">
                            @if (! $paymentMethod->isSystem() && auth()->user()->can('payment_methods.edit'))
                                <flux:button variant="ghost" size="sm" icon="pencil" wire:click="openEdit({{ $paymentMethod->id }})" />
                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    :icon="$paymentMethod->is_active ? 'archive-box' : 'arrow-uturn-left'"
                                    :title="$paymentMethod->is_active ? __('Désactiver') : __('Réactiver')"
                                    wire:click="toggleActive({{ $paymentMethod->id }})"
                                />
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2">
                                <flux:icon name="credit-card" class="h-8 w-8 text-zinc-300" />
                                <flux:text class="text-zinc-400">{{ __('Aucun mode de paiement.') }}</flux:text>
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    {{-- Méthodes marchandes --}}
    <div class="mb-6 mt-10 flex items-center justify-between">
        <div>
            <flux:heading level="2" size="lg">{{ __('Paiements aux fournisseurs') }}</flux:heading>
            <flux:text class="mt-1 text-zinc-500">{{ __('Méthodes de paiement du marchand, utilisées pour payer les factures des fournisseurs (chèque, TEF, carte de crédit…)') }}</flux:text>
        </div>
        @can('payment_methods.create')
            <flux:button variant="primary" icon="plus" wire:click="openCreateMerchant">
                {{ __('Ajouter') }}
            </flux:button>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nom') }}</flux:table.column>
                <flux:table.column class="max-sm:hidden">{{ __('Compte au grand livre') }}</flux:table.column>
                <flux:table.column />
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($merchantMethods as $merchant)
                    <flux:table.row :key="'merchant-'.$merchant->id" @class(['opacity-50' => ! $merchant->is_active])>
                        <flux:table.cell variant="strong">
                            {{ $merchant->name }}
                            @unless ($merchant->is_active)
                                <flux:badge size="sm" class="ms-2">{{ __('Inactif') }}</flux:badge>
                            @endunless
                        </flux:table.cell>
                        <flux:table.cell class="max-sm:hidden">{{ $merchant->cashAccount()->code }} — {{ $merchant->cashAccount()->name }}</flux:table.cell>
                        <flux:table.cell class="text-right">
                            @can('payment_methods.edit')
                                <flux:button variant="ghost" size="sm" icon="pencil" wire:click="openEditMerchant({{ $merchant->id }})" />
                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    :icon="$merchant->is_active ? 'archive-box' : 'arrow-uturn-left'"
                                    :title="$merchant->is_active ? __('Désactiver') : __('Réactiver')"
                                    wire:click="toggleMerchantActive({{ $merchant->id }})"
                                />
                            @endcan
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="3" class="py-8 text-center">
                            <flux:text class="text-zinc-400">{{ __('Aucune méthode de paiement du marchand.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="showMerchantModal" class="w-full max-w-sm">
        <flux:heading class="mb-1">{{ $editingMerchantId ? __('Modifier la méthode marchande') : __('Nouvelle méthode marchande') }}</flux:heading>

        <form wire:submit="saveMerchant" class="mt-6 space-y-4">
            <flux:field>
                <flux:label>{{ __('Nom') }}</flux:label>
                <flux:input wire:model="merchantName" type="text" placeholder="Chèque" required autofocus />
                <flux:error name="merchantName" />
            </flux:field>

            <flux:field>
                <flux:label class="gap-1.5">
                    {{ __('Compte au grand livre') }}
                    <flux:tooltip :content="__('Compte crédité par les paiements aux fournisseurs faits avec ce mode : une encaisse, ou le passif d\'une carte de crédit d\'entreprise.')">
                        <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
                    </flux:tooltip>
                </flux:label>
                <flux:select wire:model="merchantLedgerAccountId">
                    @foreach ($merchantAccounts as $account)
                        <flux:select.option :value="$account->id">{{ $account->code }} — {{ $account->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:error name="merchantLedgerAccountId" />
            </flux:field>

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showMerchantModal', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ $editingMerchantId ? __('Mettre à jour') : __('Créer') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showModal" class="w-full max-w-sm">
        <flux:heading class="mb-1">{{ $editingId ? __('Modifier le mode de paiement') : __('Nouveau mode de paiement') }}</flux:heading>

        <form wire:submit="save" class="mt-6 space-y-4">
            <flux:field>
                <flux:label>{{ __('Nom') }}</flux:label>
                <flux:input wire:model="name" type="text" placeholder="Visa" required autofocus />
                <flux:error name="name" />
            </flux:field>

            <flux:field>
                <flux:checkbox wire:model="isUsableOnDelivery" :label="__('Utilisable à la livraison')" />
                <flux:description>{{ __('Le livreur peut enregistrer ce mode pour un paiement à la livraison (ex. : TPV portatif).') }}</flux:description>
            </flux:field>

            <flux:field>
                <flux:label>{{ __('Compte au grand livre') }}</flux:label>
                <flux:select wire:model="ledgerAccountId">
                    <flux:select.option value="">{{ __('Encaisse CAD (par défaut)') }}</flux:select.option>
                    @foreach ($cashAccounts as $account)
                        <flux:select.option :value="$account->id">{{ $account->code }} — {{ $account->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:description>{{ __('Compte d\'encaisse ou de compensation où passent les paiements reçus par ce mode.') }}</flux:description>
                <flux:error name="ledgerAccountId" />
            </flux:field>

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showModal', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ $editingId ? __('Mettre à jour') : __('Créer') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
