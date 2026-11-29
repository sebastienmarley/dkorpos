<div class="sm:p-6">
    {{-- En-tête --}}
    <div class="mb-6 grid grid-cols-1 items-center gap-4 sm:grid-cols-2 md:grid-cols-[1fr_auto_1fr]">
        {{-- En sm, le titre prend la ligne ; client et vendeurs à gauche, Imprimer et Envoyer à droite en dessous. --}}
        <div class="sm:max-md:col-span-2">
            <flux:link :href="route('customer-orders.index')" wire:navigate class="text-sm">
                ← {{ __('Commandes clients') }}
            </flux:link>
            <div class="mt-1 flex items-center gap-3 max-sm:justify-center">
                <flux:heading level="1" size="xl">{{ __('Commande #:id', ['id' => $order->id]) }}</flux:heading>
                <flux:badge :color="$order->status->color()" size="sm">{{ $order->status->label() }}</flux:badge>
                @if ($order->store && $order->store_id !== (int) auth()->user()->store_id)
                    {{-- Commande d'un autre magasin (ex. ouverte à l'entrepôt qui le sert) : on voit d'où elle vient. --}}
                    <flux:badge color="sky" size="sm" icon="building-storefront">{{ $order->store->name }}</flux:badge>
                @endif
            </div>
            <flux:text class="mt-1 text-zinc-500 max-sm:text-center">
                {{ __('Créée le :date', ['date' => $order->created_at->format('Y-m-d')]) }}
                @if ($order->creator)
                    {{ __('par :name', ['name' => $order->creator->fullName()]) }}
                @endif
            </flux:text>
        </div>

        {{-- Client et vendeurs --}}
        <div class="flex flex-col items-center gap-2 sm:max-md:items-start">
            {{-- Les vendeurs à droite du client à partir de sm ; en dessous en xs, où le client prend la largeur. --}}
            <div class="flex flex-col items-center gap-2 max-sm:w-full sm:flex-row sm:flex-wrap sm:gap-x-4">
                <div class="flex items-center justify-center gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 max-sm:w-full dark:border-zinc-700 dark:bg-zinc-800">
                    <flux:icon.user class="h-4 w-4 text-zinc-400" />
                    <span class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $order->customer->firstname }} {{ $order->customer->lastname }}</span>
                </div>

                <div class="text-center text-sm text-zinc-600 sm:text-left dark:text-zinc-300">
                    <span class="font-medium">{{ __('Vendeur(s)') }} :</span>
                    {{ $order->salespeople->map(fn ($salesperson) => $salesperson->fullName())->join(', ') ?: '—' }}
                </div>
            </div>

            @if ($order->customer->credit_balance->isPositive())
                <flux:badge color="green" size="sm" icon="wallet">{{ __('Crédit au compte : :amount $', ['amount' => $order->customer->credit_balance->toDecimal()]) }}</flux:badge>
            @endif
        </div>

        <div class="flex flex-col items-start gap-2 sm:items-end">
            <div class="flex flex-wrap gap-2">
                <flux:button variant="ghost" icon="printer" :href="route('customer-orders.print', $order)" target="_blank">
                    {{ __('Imprimer') }}
                </flux:button>
                @if (filled($order->customer->email))
                    <flux:button variant="ghost" icon="envelope" wire:click="emailToCustomer" wire:confirm="{{ __('Envoyer la commande à :email?', ['email' => $order->customer->email]) }}">
                        {{ __('Envoyer par courriel') }}
                    </flux:button>
                @endif
            </div>
        </div>
    </div>

    {{-- Actions : la commande sur la première ligne, les articles sur la deuxième. Pleine largeur à partir de md ; en sm, les boutons d'ajout remplissent leur ligne et le scan UPC prend la suivante. --}}
    @php($showsShippingActions = $order->lines->contains(fn ($line) => ! $line->isService() && $line->status->isPickable()))
    <div class="mb-3 space-y-2">
        <div class="flex flex-wrap gap-2">
            @can('customer_orders.edit')
                <flux:button variant="primary" icon="user-plus" wire:click="openCustomerModal" class="max-sm:w-full sm:flex-1">
                    {{ __('Changer le client') }}
                </flux:button>
            @endcan

            @can('customer_orders.assign_salespeople')
                <flux:button icon="users" wire:click="openSalespeopleModal" class="max-sm:w-full sm:flex-1">
                    {{ __('Ajouter un vendeur') }}
                </flux:button>
            @endcan

            @can('customer_orders.edit')
                @if ($showsShippingActions && $order->store?->offersDelivery())
                    <flux:button icon="truck" x-on:click="$dispatch('open-delivery-modal')" class="flex-1">{{ __('Livraison') }}</flux:button>
                @endif
                @if ($showsShippingActions && $order->store?->offersShipping())
                    <flux:button icon="paper-airplane" x-on:click="$dispatch('open-delivery-modal', { method: 'shipping' })" class="flex-1">{{ __('Expédition') }}</flux:button>
                @endif
            @endcan
        </div>

        @can('customer_orders.edit')
            <div class="flex flex-wrap items-start gap-2">
                <flux:button icon="plus" wire:click="openProductModal" class="max-sm:w-full sm:flex-1">{{ __('Ajouter un produit') }}</flux:button>
                <flux:button icon="wrench" wire:click="openServiceModal" class="max-sm:w-full sm:flex-1">{{ __('Ajouter un service') }}</flux:button>
                @can('parts.view')
                    <flux:button icon="puzzle-piece" x-on:click="$dispatch('open-part-picker')" class="max-sm:w-full sm:flex-1">{{ __('Ajouter une pièce') }}</flux:button>
                @endcan

                <form wire:submit="scanUpc" class="w-full md:w-auto md:flex-1">
                    <flux:field>
                        <flux:input wire:model="upcScan" icon="qr-code" inputmode="numeric" autocomplete="off" autofocus :placeholder="__('Scanner un UPC…')" />
                        <flux:error name="upcScan" />
                    </flux:field>
                </form>
            </div>
        @endcan
    </div>

    {{-- Produits --}}
    <div class="mb-6">
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Produit') }}</flux:table.column>
                    <flux:table.column>{{ __('Fournisseur') }}</flux:table.column>
                    <flux:table.column>{{ __('Statut') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('En stock') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('En commande') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Qté totale') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Prix') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Total') }}</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @php($canEditLines = auth()->user()->can('customer_orders.edit'))
                    @forelse ($order->lines as $line)
                        <flux:table.row
                            :key="$line->id"
                            x-on:click="{{ $canEditLines ? '$wire.openLineModal('.$line->id.')' : '' }}"
                            :class="$canEditLines ? 'cursor-pointer hover:bg-zinc-50 dark:hover:bg-zinc-800' : ''"
                        >
                            <flux:table.cell variant="strong">
                                @if ($line->isService())
                                    {{ $line->service->name }}
                                    <flux:badge size="sm" color="blue" class="ms-1">{{ __('Service') }}</flux:badge>
                                    <div class="max-w-xs truncate text-xs font-normal text-zinc-500">{{ $line->description }}</div>
                                @elseif ($line->isPart())
                                    {{ $line->part->model }}
                                    <flux:badge size="sm" color="amber" class="ms-1">{{ __('Pièce') }}</flux:badge>
                                    @if ($line->is_no_charge)
                                        <flux:badge size="sm" color="green" class="ms-1">{{ __('Sans frais') }}</flux:badge>
                                    @endif
                                    <div class="max-w-xs truncate text-xs font-normal text-zinc-500">{{ $line->part->description }}</div>
                                @else
                                    {{ $line->product->model }}
                                    <span class="font-normal text-zinc-500">#{{ $line->product_id }}</span>
                                    @if ($line->is_custom)
                                        <flux:badge size="sm" color="purple" class="ms-1">{{ __('Sur mesure') }}</flux:badge>
                                        <div class="max-w-xs truncate text-xs font-normal text-zinc-500">{{ $line->description }}</div>
                                    @endif
                                    @if ($line->demo)
                                        <flux:badge size="sm" color="purple" class="ms-1">{{ $line->demo->is_as_is ? __('Démonstrateur · tel quel') : __('Démonstrateur') }}</flux:badge>
                                    @elseif ($line->product_clearance_id)
                                        <flux:badge size="sm" color="red" class="ms-1">{{ __('Liquidation') }}</flux:badge>
                                    @endif
                                @endif
                                @unless ($line->is_taxable)
                                    <div class="text-xs font-normal text-zinc-400">{{ __('Non taxable') }}</div>
                                @endunless
                                @if ($line->note)
                                    <div class="max-w-xs truncate text-xs font-normal text-zinc-400">{{ $line->note }}</div>
                                @endif
                                @foreach ($line->transfers->filter(fn ($transfer) => $transfer->status->isOpen()) as $transfer)
                                    <div class="text-xs font-normal text-cyan-700 dark:text-cyan-400">{{ __('Transfert de :store — :status', ['store' => $transfer->fromStore->name, 'status' => mb_strtolower($transfer->status->label())]) }}</div>
                                @endforeach
                                @if ($line->location)
                                    <div class="text-xs font-normal text-sky-700 dark:text-sky-400">{{ __('Emplacement : :location', ['location' => $line->location->label()]) }}</div>
                                @endif
                                @foreach ($line->defectiveProducts as $defective)
                                    <div class="text-xs font-normal text-amber-600 dark:text-amber-400">{{ __('Défectueux — dossier #:id · :resolution', ['id' => $defective->id, 'resolution' => $defective->resolution->label()]) }}</div>
                                @endforeach
                                @if ($line->cancellation_fee && ! $line->cancellation_fee->isZero())
                                    <div class="text-xs font-normal text-red-600 dark:text-red-400">{{ __('Frais d\'annulation : :fee $', ['fee' => $line->cancellation_fee->toDecimal()]) }}</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ match (true) { $line->isService() => $line->supplier?->name ?? __('Interne'), $line->isPart() => $line->part->supplier->name, default => $line->product->supplier->name } }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$line->status->color()" size="sm">{{ $line->status->label() }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell align="end">{{ $line->isService() ? '—' : $line->quantity_reserved }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $line->isService() ? '—' : $line->quantity_on_order }}</flux:table.cell>
                            <flux:table.cell align="end">{{ $line->quantity }}</flux:table.cell>
                            <flux:table.cell align="end">
                                {{ $line->unit_price->format() }}
                                @if ($line->regular_unit_price && $line->regular_unit_price->greaterThan($line->unit_price))
                                    <div class="text-xs text-zinc-400 line-through" title="{{ $line->promotion?->name }}">{{ $line->regular_unit_price->format() }}</div>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end">{{ $line->total->format() }}</flux:table.cell>
                            <flux:table.cell align="end">
                                @can('customer_orders.edit')
                                    @if ($line->status->isEditable())
                                        <flux:button size="sm" variant="ghost" icon="x-mark" wire:click.stop="removeLine({{ $line->id }})" :label="__('Retirer')" />
                                    @endif
                                @endcan
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-8 text-center">
                                <flux:text class="text-zinc-400">{{ __('Aucun produit dans cette commande.') }}</flux:text>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        <div class="mt-4 grid gap-6 md:grid-cols-[1fr_18rem]">
            {{-- Paiements --}}
            <div>
                <flux:heading size="sm" class="mb-2">{{ __('Paiements') }}</flux:heading>
                @forelse ($order->payments as $payment)
                    <div wire:key="payment-{{ $payment->id }}" class="flex justify-between border-b border-zinc-100 py-1 text-sm dark:border-zinc-800">
                        <span class="text-zinc-600 dark:text-zinc-300">
                            {{ $payment->created_at->format('Y-m-d H:i') }} · {{ $payment->type === \App\Enums\CustomerPaymentType::Payment ? $payment->paymentMethod?->name : $payment->type->label().($payment->paymentMethod ? ' — '.$payment->paymentMethod->name : '') }}
                            @if ($payment->receiver)
                                <span class="text-zinc-400">· {{ $payment->receiver->fullName() }}</span>
                            @endif
                        </span>
                        <span @class(['text-red-600 dark:text-red-400' => $payment->amount->isNegative()])>{{ $payment->amount->format() }}</span>
                    </div>
                @empty
                    <flux:text class="text-sm text-zinc-400">{{ __('Aucun paiement.') }}</flux:text>
                @endforelse
            </div>

            {{-- Totaux --}}
            <dl class="space-y-1 text-sm">
                <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Sous-total') }}</dt><dd>{{ $order->subtotal->format() }}</dd></div>
                @foreach ($order->taxLines as $taxLine)
                    <div class="flex justify-between">
                        <dt class="text-zinc-500">
                            {{ $taxLine->name }}
                            <span class="text-xs text-zinc-400">{{ rtrim(rtrim(number_format($taxLine->rate, 3, '.', ''), '0'), '.') }} %@if ($taxLine->registrationNumber()) · {{ $taxLine->registrationNumber() }}@endif</span>
                        </dt>
                        <dd>{{ $taxLine->amount->format() }}</dd>
                    </div>
                @endforeach
                <div class="flex justify-between font-medium"><dt>{{ __('Total') }}</dt><dd>{{ $order->total->format() }}</dd></div>
                <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Payé') }}</dt><dd>{{ $order->amount_paid->format() }}</dd></div>
                <div class="flex justify-between border-t border-zinc-200 pt-1 font-semibold dark:border-zinc-700">
                    <dt>{{ $order->balance_due->isNegative() ? __('Crédit du client') : __('Solde à payer') }}</dt>
                    <dd>{{ $order->balance_due->abs()->format() }}</dd>
                </div>

                @if ($order->credit()->isPositive())
                    @can('customer_orders.edit')
                        <div class="flex flex-col gap-2 pt-2">
                            <flux:button size="sm" icon="banknotes" wire:click="openCreditRefundModal">{{ __('Rembourser le crédit') }}</flux:button>
                            <flux:button
                                size="sm"
                                icon="wallet"
                                wire:click="transferCreditToCustomer"
                                wire:confirm="{{ __('Porter :amount $ au compte du client ? La commande sera soldée.', ['amount' => $order->credit()->toDecimal()]) }}"
                            >
                                {{ __('Porter au compte du client') }}
                            </flux:button>
                        </div>
                    @endcan
                @endif
            </dl>
        </div>
    </div>

    {{-- Avis au client --}}
    @if ($order->notices->isNotEmpty())
        <div class="mb-6">
            <flux:heading size="sm" class="mb-2">{{ __('Avis au client') }}</flux:heading>

            @if (blank($order->customer->email) && $order->notices->contains(fn ($notice) => $notice->status === \App\Enums\CustomerNoticeStatus::NoEmail))
                <flux:callout icon="phone" color="amber" class="mb-3">
                    <flux:callout.text>{{ __('Aucun avis envoyé : aviser le client par téléphone.') }}</flux:callout.text>
                </flux:callout>
            @endif

            @foreach ($order->notices as $notice)
                <div wire:key="notice-{{ $notice->id }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 py-1 text-sm dark:border-zinc-800">
                    <span class="text-zinc-600 dark:text-zinc-300">
                        {{ $notice->created_at->format('Y-m-d H:i') }} · {{ $notice->type->label() }}
                        @if ($notice->recipient)
                            <span class="text-zinc-400">· {{ $notice->recipient }}</span>
                        @endif
                        @if ($notice->creator)
                            <span class="text-zinc-400">· {{ $notice->creator->fullName() }}</span>
                        @endif
                    </span>
                    <span class="flex items-center gap-2">
                        <flux:badge size="sm" :color="$notice->status->color()">{{ $notice->status->label() }}</flux:badge>
                        @if ($notice->isResendable())
                            <flux:button size="xs" icon="arrow-path" wire:click="resendNotice({{ $notice->id }})">{{ __('Renvoyer') }}</flux:button>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif

    <livewire:customer-orders.deliveries :order="$order" />

    {{-- Poursuivre : en bas à droite du contenu, pleine largeur sur téléphone --}}
    @can('customer_orders.edit')
        @if ($order->balance_due->isPositive() || $order->lines->contains(fn ($line) => $line->status->isPickable() && $line->quantity_reserved > 0))
            <div class="mb-6 flex justify-end">
                <flux:button variant="primary" icon="shopping-cart" wire:click="openPickupModal" class="max-sm:w-full">{{ __('Poursuivre') }}</flux:button>
            </div>
        @endif
    @endcan

    {{-- Écritures au grand livre (#177) --}}
    @can('ledger.view')
        <div class="mb-6">
            <livewire:accounting.document-entries :document="$order" :key="'ledger-order-'.$order->id" />
        </div>
    @endcan

    @can('customer_orders.assign_salespeople')
        <flux:modal wire:model="showSalespeopleModal" class="w-full max-w-lg">
            <flux:heading class="mb-1">{{ __('Vendeurs') }}</flux:heading>
            <flux:text class="text-zinc-500">{{ __('Répartir la vente entre un maximum de 3 vendeurs. La somme doit être de 100 %.') }}</flux:text>

            <form wire:submit="saveSalespeople" class="mt-6 space-y-3">
                @foreach ($salespeopleDraft as $index => $row)
                    <div wire:key="draft-{{ $index }}" class="flex items-start gap-2">
                        <div class="flex-1">
                            <flux:select wire:model="salespeopleDraft.{{ $index }}.user_id">
                                <flux:select.option value="">{{ __('Sélectionner un employé…') }}</flux:select.option>
                                @foreach ($this->getEmployees() as $employee)
                                    <flux:select.option :value="$employee->id" :disabled="collect($salespeopleDraft)->except($index)->pluck('user_id')->contains($employee->id)">{{ $employee->fullName() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="salespeopleDraft.{{ $index }}.user_id" />
                        </div>

                        <div class="w-28">
                            <flux:select wire:model="salespeopleDraft.{{ $index }}.percent">
                                @foreach (collect(\App\Livewire\CustomerOrders\Show::PERCENT_OPTIONS)->when(! in_array((int) $row['percent'], \App\Livewire\CustomerOrders\Show::PERCENT_OPTIONS, true), fn ($options) => $options->push((int) $row['percent']))->sort() as $percent)
                                    <flux:select.option :value="$percent">{{ $percent }} %</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="salespeopleDraft.{{ $index }}.percent" />
                        </div>

                        @if (count($salespeopleDraft) > 1)
                            <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removeSalesperson({{ $index }})" :label="__('Retirer')" />
                        @endif
                    </div>
                @endforeach

                <flux:error name="salespeopleDraft" />

                @if (count($salespeopleDraft) < \App\Livewire\CustomerOrders\Show::MAX_SALESPEOPLE)
                    <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addSalesperson">{{ __('Ajouter un vendeur') }}</flux:button>
                @endif

                <div class="flex justify-end gap-3 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showSalespeopleModal', false)">{{ __('Annuler') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Enregistrer') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    {{-- Changement de client --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showCustomerModal" class="w-full max-w-lg">
            <flux:heading class="mb-1">{{ __('Changer le client') }}</flux:heading>

            <div class="mt-6">
                <x-customer-search :results="$customerResults" :search="$customerSearch" select="selectCustomer" />
            </div>
        </flux:modal>
    @endcan

    {{-- Recherche de produit --}}
    @can('customer_orders.edit')
        <flux:modal wire:model.live="showProductModal" class="w-full max-w-lg">
            <flux:heading class="mb-1">{{ __('Ajouter un produit') }}</flux:heading>

            @if (filled($pendingUpc))
                <flux:callout icon="qr-code" color="amber" class="mt-4">
                    <flux:callout.heading>{{ __('UPC :upc introuvable', ['upc' => $pendingUpc]) }}</flux:callout.heading>
                    <flux:callout.text>{{ __('Cherchez le produit pour l\'ajouter à la commande.') }}</flux:callout.text>
                    @if ($this->canLinkPendingUpc())
                        <flux:checkbox wire:model="linkPendingUpc" :label="__('Associer cet UPC au produit choisi')" class="mt-2" />
                    @endif
                </flux:callout>
            @endif

            <div class="mt-6 space-y-4">
                <flux:field>
                    <flux:label>{{ __('Fournisseur') }}</flux:label>
                    <flux:select wire:model.live="productSupplierId">
                        <flux:select.option value="">{{ __('Tous — recherche par ID seulement') }}</flux:select.option>
                        @foreach ($this->getSuppliers() as $supplier)
                            <flux:select.option :value="$supplier->id">{{ $supplier->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </flux:field>

                <flux:field>
                    <flux:label>{{ filled($productSupplierId) ? __('Produit') : __('ID du produit') }}</flux:label>
                    <flux:input
                        wire:model.live.debounce.300ms="productSearch"
                        icon="magnifying-glass"
                        :placeholder="filled($productSupplierId) ? __('ID, modèle ou collection…') : __('ID du produit…')"
                    />

                    @if (filled($productSearch))
                        <div class="mt-2 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                            @php($productResults = $this->getProductResults())
                            @php($markdowns = $this->getMarkdownsFor($productResults))
                            @forelse ($productResults as $result)
                                <div wire:key="product-result-{{ $result->id }}">
                                    <button type="button" wire:click="addProduct({{ $result->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                        <span class="min-w-0">
                                            <span class="font-medium text-zinc-900 dark:text-white">{{ $result->model }}</span>
                                            <span class="text-zinc-500"> · {{ $result->supplier->name }} · #{{ $result->id }}</span>
                                        </span>
                                        @if ($result->is_custom)
                                            <flux:badge size="sm" color="purple">{{ __('Sur mesure') }}</flux:badge>
                                        @elseif ($markdowns[$result->id]['clearance'] ?? null)
                                            <flux:badge size="sm" color="red">{{ __('Liquidation :price', ['price' => $markdowns[$result->id]['clearance']->price->format()]) }}</flux:badge>
                                        @endif
                                    </button>
                                    @foreach ($markdowns[$result->id]['demos'] ?? [] as $demo)
                                        <button type="button" wire:key="demo-result-{{ $demo->id }}" wire:click="addDemo({{ $demo->id }})" class="flex w-full items-center justify-between gap-3 bg-purple-50/50 py-1.5 ps-6 pe-3 text-left text-xs hover:bg-purple-50 dark:bg-purple-950/20 dark:hover:bg-purple-950/40">
                                            <span class="min-w-0 truncate">
                                                <span class="font-medium">{{ __('Démonstrateur') }} · {{ $demo->price->format() }}</span>
                                                @if ($demo->is_as_is)
                                                    · {{ __('tel quel') }}
                                                @endif
                                                @if ($demo->note)
                                                    <span class="text-zinc-500"> · {{ $demo->note }}</span>
                                                @endif
                                            </span>
                                            <flux:icon.plus class="h-3.5 w-3.5 text-zinc-400" />
                                        </button>
                                    @endforeach
                                </div>
                            @empty
                                <div class="px-3 py-2 text-sm text-zinc-400">{{ __('Aucun produit trouvé.') }}</div>
                            @endforelse
                        </div>
                    @endif
                </flux:field>

                @if (filled($productSupplierId))
                    <flux:field>
                        <flux:label>{{ __('Chercher dans les listes de prix') }}</flux:label>
                        <flux:input wire:model.live.debounce.300ms="priceListSearch" icon="magnifying-glass" :placeholder="__('Modèle ou collection…')" />

                        @if (filled($priceListSearch))
                            <div class="mt-2 divide-y divide-zinc-200 overflow-hidden rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
                                @forelse ($this->getPriceListResults() as $result)
                                    <button type="button" wire:key="price-list-{{ $result->id }}" wire:click="addFromPriceList({{ $result->id }})" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                        <span class="min-w-0">
                                            <span class="font-medium text-zinc-900 dark:text-white">{{ $result->model }}</span>
                                            @if ($result->collection)
                                                <span class="text-zinc-500"> · {{ $result->collection }}</span>
                                            @endif
                                        </span>
                                        <span class="flex-shrink-0 text-zinc-500">{{ $result->cost?->format() ?? '—' }}</span>
                                    </button>
                                @empty
                                    <div class="px-3 py-2 text-sm text-zinc-400">{{ __('Aucun résultat dans les listes de prix actives.') }}</div>
                                @endforelse
                            </div>
                        @endif
                    </flux:field>
                @endif
            </div>
        </flux:modal>
    @endcan

    {{-- Édition d'une ligne --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showLineModal" class="w-full max-w-lg">
            @if ($editingLine)
                {{-- Une clé par ligne : sans elle, Livewire réutilise les champs de la ligne éditée avant (ex. En stock / En
                     commande d'un produit à la place de Quantité à commander / Prix vendant d'une pièce) et en garde les valeurs. --}}
                <div wire:key="edit-line-{{ $editingLine->id }}">
                @if ($editingLine->isService())
                    <flux:heading class="mb-1">{{ $editingLine->service->name }} <span class="font-normal text-zinc-500">· {{ $editingLine->supplier?->name ?? __('Interne') }}</span></flux:heading>
                @elseif ($editingLine->isPart())
                    <flux:heading class="mb-1">{{ __('Pièce') }} {{ $editingLine->part->model }} <span class="font-normal text-zinc-500">· {{ $editingLine->part->supplier->name }}</span></flux:heading>
                    <flux:text class="text-sm text-zinc-500">{{ $editingLine->part->description }}</flux:text>
                @else
                    <flux:heading class="mb-1">{{ $editingLine->product->model }} <span class="font-normal text-zinc-500">#{{ $editingLine->product_id }}</span></flux:heading>
                @endif
                <flux:badge :color="$editingLine->status->color()" size="sm">{{ $editingLine->status->label() }}</flux:badge>

                {{-- Article remis au client (ramassé, livré, expédié, complété) : il est sorti de l'inventaire. Seuls la note,
                     le retour et le défectueux restent offerts. --}}
                @php($handedOver = $editingLine->status->isHandedOver())

                @if ($handedOver)
                    <flux:text class="mt-3 text-sm text-zinc-500">
                        {{ __('Remis au client : :count × :price', ['count' => $editingLine->quantity, 'price' => $editingLine->unit_price->format()]) }}
                    </flux:text>
                @endif

                @unless ($editingLine->isService() || $handedOver)
                    <div class="mt-4 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                        <livewire:line-placement :line-id="$editingLine->id" :key="'placement-'.$editingLine->id" />
                    </div>
                @endunless

                @if ($editingLine->product_id && ! $editingLine->is_custom && ! $handedOver)
                    <div class="mt-4">
                        <livewire:customer-orders.line-transfer :line-id="$editingLine->id" :key="'transfer-'.$editingLine->id" />
                    </div>
                @endif

                <form wire:submit="saveLine" class="mt-6 space-y-4">
                    @php($editable = $editingLine->status->isEditable())

                    @if ($handedOver)
                        {{-- Rien à modifier : quantités, prix et rangement sont figés une fois l'article remis. --}}
                    @elseif ($editingLine->isService())
                    <flux:field>
                        <flux:label>{{ __('Description') }}</flux:label>
                        <flux:input wire:model="editDescription" :disabled="! $editable" />
                        <flux:error name="editDescription" />
                    </flux:field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Quantité') }}</flux:label>
                            <flux:input wire:model="editQuantity" type="number" min="1" :disabled="! $editable" />
                            <flux:error name="editQuantity" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Prix vendant') }}</flux:label>
                            <flux:input wire:model="editUnitPrice" inputmode="decimal" :disabled="! $editable" />
                            <flux:error name="editUnitPrice" />
                        </flux:field>
                    </div>

                    @if (in_array($editingLine->status, [\App\Enums\CustomerOrderLineStatus::ToDo, \App\Enums\CustomerOrderLineStatus::Ordered], true))
                        <div class="rounded-lg border border-emerald-200 p-3 dark:border-emerald-900">
                            <flux:text class="mb-2 text-sm">{{ __('Le service a été rendu au client ?') }}</flux:text>
                            <flux:button type="button" size="sm" icon="check-circle" wire:click="completeService({{ $editingLine->id }})">{{ __('Marquer complété') }}</flux:button>
                        </div>
                    @endif
                    @elseif ($editingLine->is_custom)
                    @php($customEditable = $editingLine->status === \App\Enums\CustomerOrderLineStatus::OnOrder && $editingLine->quantity_reserved === 0)
                    <flux:field>
                        <flux:label>{{ __('Spécifications') }}</flux:label>
                        <flux:textarea wire:model="editDescription" rows="2" :disabled="! $customEditable" />
                        <flux:error name="editDescription" />
                    </flux:field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Quantité') }}</flux:label>
                            <flux:input wire:model="editQuantity" type="number" min="1" :disabled="! $customEditable" />
                            <flux:error name="editQuantity" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('No de soumission') }}</flux:label>
                            <flux:input wire:model="editQuoteNumber" :disabled="! $customEditable" />
                            <flux:error name="editQuoteNumber" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Coût soumis') }}</flux:label>
                            <flux:input wire:model="editUnitCost" inputmode="decimal" :disabled="! $customEditable" />
                            <flux:error name="editUnitCost" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Prix vendant') }}</flux:label>
                            <flux:input wire:model="editUnitPrice" inputmode="decimal" :disabled="! $customEditable" />
                            <flux:error name="editUnitPrice" />
                        </flux:field>
                    </div>
                    @elseif ($editingLine->isPart())
                    @php($partPriceEditable = ! $editingLine->status->isHandedOver() && $editingLine->status->isBillable())
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Quantité à commander') }}</flux:label>
                            <flux:input wire:model="editOnOrder" type="number" min="1" :disabled="! $editable" />
                            <flux:error name="editOnOrder" />
                        </flux:field>

                        <flux:field>
                            <flux:label>
                                {{ __('Prix vendant') }}
                                <span class="ms-1 font-normal text-zinc-400">{{ __('calculé : :price $', ['price' => $editingLine->part->selling_price->toDecimal()]) }}</span>
                            </flux:label>
                            <flux:input wire:model="editUnitPrice" inputmode="decimal" :disabled="! $partPriceEditable || $editNoCharge" />
                            <flux:error name="editUnitPrice" />
                        </flux:field>
                    </div>

                    <div class="flex items-center gap-2">
                        <flux:checkbox wire:model.live="editNoCharge" :label="__('Sans frais')" :disabled="! $partPriceEditable" />
                        <flux:tooltip :content="__('Pièce remise gratuitement au client (ex. : sous garantie) : prix de 0 $.')">
                            <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
                        </flux:tooltip>
                    </div>
                    @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>
                                {{ __('En stock (réservé)') }}
                                <span class="ms-1 font-normal text-zinc-400">{{ __('max. :count', ['count' => $editingLine->quantity_reserved + ($editingLine->product->stockAt($order->stockStoreId())?->quantityAvailable() ?? 0)]) }}</span>
                            </flux:label>
                            <flux:input wire:model="editReserved" type="number" min="0" :disabled="! $editable" />
                            <flux:error name="editReserved" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('En commande') }}</flux:label>
                            <flux:input wire:model="editOnOrder" type="number" min="0" :disabled="! $editable" />
                            <flux:error name="editOnOrder" />
                        </flux:field>
                    </div>

                    <flux:field>
                        <flux:label>{{ __('Prix vendant') }}</flux:label>
                        <flux:input wire:model="editUnitPrice" inputmode="decimal" :disabled="! $editable" />
                        <flux:description>{{ __('Prix suggéré : :price $', ['price' => $editingLine->product->selling_price->toDecimal()]) }}</flux:description>
                        <flux:error name="editUnitPrice" />
                    </flux:field>
                    @endif

                    <flux:field>
                        <flux:label>{{ __('Note') }}</flux:label>
                        <flux:textarea wire:model="editNote" rows="3" />
                        <flux:error name="editNote" />
                    </flux:field>

                    @if ($editingLine->status === \App\Enums\CustomerOrderLineStatus::Ordered && $editingLine->supplierOrderLine && $editingLine->quantity_on_order > 0)
                        <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                            <flux:text class="mb-2 text-sm">
                                {{ __(':count commandé(s) sur :number, déjà envoyée au fournisseur.', ['count' => $editingLine->quantity_on_order, 'number' => $editingLine->supplierOrderLine->order->number]) }}
                            </flux:text>
                            <flux:button
                                type="button"
                                size="sm"
                                icon="no-symbol"
                                x-on:click="$wire.set('showLineModal', false); $dispatch('open-supplier-line-cancellation', { lineId: {{ $editingLine->supplier_order_line_id }} })"
                            >
                                {{ __('Demander l\'annulation au fournisseur') }}
                            </flux:button>
                        </div>
                    @elseif ($editingLine->status === \App\Enums\CustomerOrderLineStatus::CancellationRequested)
                        <flux:callout icon="clock" color="amber" :text="__('Demande d\'annulation envoyée au fournisseur : en attente de sa réponse. Confirmée, la ligne est annulée sans frais.')" />
                    @endif

                    @if (in_array($editingLine->status, [\App\Enums\CustomerOrderLineStatus::Ordered, \App\Enums\CustomerOrderLineStatus::CancellationRequested], true) && $editingLine->quantity_on_order > 0)
                        @php($cancellationFee = $order->cancellationFeeFor($editingLine, $editingLine->quantity_on_order))
                        <div class="rounded-lg border border-red-200 p-3 dark:border-red-900">
                            <flux:text class="mb-2 text-sm">
                                {{ __('Le client ne veut pas attendre la réponse du fournisseur : annuler maintenant avec :percent % de frais (:fee $ avant taxes).', [
                                    'percent' => rtrim(rtrim(number_format($order->store->cancellation_fee_percent ?? 0, 2), '0'), '.'),
                                    'fee' => $cancellationFee->toDecimal(),
                                ]) }}
                            </flux:text>
                            <flux:button
                                type="button"
                                size="sm"
                                variant="danger"
                                icon="x-circle"
                                wire:click="cancelLineWithFee({{ $editingLine->id }})"
                                wire:confirm="{{ __('Annuler :count article(s) avec :fee $ de frais ? La marchandise qui arrivera du fournisseur entrera en stock.', ['count' => $editingLine->quantity_on_order, 'fee' => $cancellationFee->toDecimal()]) }}"
                            >
                                {{ __('Annuler avec frais') }}
                            </flux:button>
                        </div>
                    @endif

                    @if (! $editingLine->isService() && ! $editingLine->isPart() && $editingLine->status->isHandedOver())
                        <div class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                            <flux:text class="mb-2 text-sm font-medium">{{ __('Le client rapporte cet article ?') }}</flux:text>
                            <div class="flex flex-wrap gap-2">
                                @if (! $editingLine->is_custom || auth()->user()->can('customer_orders.return_custom'))
                                    <flux:button type="button" size="sm" icon="arrow-uturn-left" wire:click="openReturnModal({{ $editingLine->id }})">{{ __('Retour') }}</flux:button>
                                @else
                                    <flux:button type="button" size="sm" icon="lock-closed" disabled :title="__('Article sur mesure : retour sur autorisation d\'un gestionnaire')">{{ __('Retour (autorisation requise)') }}</flux:button>
                                @endif
                                <flux:button type="button" size="sm" icon="wrench-screwdriver" wire:click="openDefectiveModal({{ $editingLine->id }})">{{ __('Défectueux') }}</flux:button>
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-3 pt-2">
                        <flux:button type="button" variant="ghost" wire:click="$set('showLineModal', false)">{{ __('Annuler') }}</flux:button>
                        <flux:button type="submit" variant="primary">{{ __('Enregistrer') }}</flux:button>
                    </div>
                </form>
                </div>
            @endif
        </flux:modal>
    @endcan

    {{-- Retour d'un article remis au client --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showReturnModal" class="w-full max-w-lg">
            @if ($returnLine)
                <flux:heading class="mb-1">{{ __('Retour') }} — {{ $returnLine->product->model }} <span class="font-normal text-zinc-500">#{{ $returnLine->product_id }}</span></flux:heading>
                <flux:text class="text-zinc-500">{{ __(':count remis au client à :price $', ['count' => $returnLine->quantity, 'price' => $returnLine->unit_price->toDecimal()]) }}</flux:text>

                {{-- Une clé par étape : Livewire ne réutilise pas les champs d'une étape pour ceux d'une autre. --}}
                @if ($returnStep === 'choice')
                    <div wire:key="return-step-choice">
                    <form wire:submit="continueReturn" class="mt-6 space-y-4">
                        <flux:field>
                            <flux:label>{{ __('Quantité retournée') }}</flux:label>
                            <flux:input wire:model="returnQuantity" type="number" min="1" :max="$returnLine->quantity" />
                            <flux:error name="returnQuantity" />
                        </flux:field>

                        <flux:radio.group wire:model.live="returnType" :label="__('Le client veut')">
                            <flux:radio value="exchange" :label="__('Un échange')" :description="__('L\'article revient en stock; le montant payé reste au crédit de la commande pour le produit d\'échange.')" />
                            <flux:radio value="refund" :label="__('Un remboursement')" :description="__('L\'article revient en stock, puis le client est remboursé.')" />
                        </flux:radio.group>
                        <flux:error name="returnType" />

                        <div class="flex justify-end gap-3 pt-2">
                            <flux:button type="button" variant="ghost" wire:click="$set('showReturnModal', false)">{{ __('Annuler') }}</flux:button>
                            <flux:button type="submit" variant="primary">{{ $returnType === 'refund' ? __('Continuer vers le remboursement') : __('Reprendre l\'article') }}</flux:button>
                        </div>
                    </form>
                    </div>
                @else
                    <div wire:key="return-step-refund">
                    <dl class="mt-4 space-y-1 rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800">
                        <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Quantité reprise') }}</dt><dd>{{ $returnQuantity }}</dd></div>
                        <div class="flex justify-between font-semibold"><dt>{{ __('Remboursable') }}</dt><dd>{{ \App\Support\Money::of($returnRefundableCents)->format() }}</dd></div>
                    </dl>
                    <flux:text class="mt-1 text-xs text-zinc-400">{{ __('Valeur retournée taxes incluses, sans descendre sous ce qu\'exige le reste de la commande.') }}</flux:text>

                    <form wire:submit="confirmReturnRefund" class="mt-6 space-y-3">
                        @foreach ($returnRefunds as $index => $refund)
                            <div wire:key="return-refund-{{ $index }}" class="flex flex-wrap items-start gap-2">
                                <div class="flex-1">
                                    <flux:select wire:model.live="returnRefunds.{{ $index }}.method_id">
                                        <flux:select.option value="">{{ __('Mode de remboursement…') }}</flux:select.option>
                                        @foreach ($this->getRefundMethods() as $method)
                                            <flux:select.option :value="$method['value']">{{ $method['label'] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    <flux:error name="returnRefunds.{{ $index }}.method_id" />
                                </div>
                                <div class="w-32">
                                    <flux:input wire:model.live.blur="returnRefunds.{{ $index }}.amount" inputmode="decimal" />
                                    <flux:error name="returnRefunds.{{ $index }}.amount" />
                                </div>
                                @if ((int) $refund['method_id'] === $this->cashMethodId())
                                    <flux:text class="w-full text-xs text-zinc-500">{{ __('À remettre en comptant (arrondi au 5 ¢) : :amount $', ['amount' => $this->roundedCash($refund['amount'])->toDecimal()]) }}</flux:text>
                                @endif
                                @if (count($returnRefunds) > 1)
                                    <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removeReturnRefund({{ $index }})" :label="__('Retirer')" />
                                @endif
                            </div>
                        @endforeach

                        <div class="flex items-center justify-between">
                            <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addReturnRefund">{{ __('Ajouter un mode') }}</flux:button>
                            <flux:text class="text-sm">{{ __('Total remboursé : :amount $', ['amount' => $this->returnRefundsTotal()->toDecimal()]) }}</flux:text>
                        </div>

                        <flux:error name="returnRefunds" />

                        <div class="flex justify-between gap-3 pt-2">
                            <flux:button type="button" variant="ghost" icon="arrow-left" wire:click="backToReturnChoice">{{ __('Retour') }}</flux:button>
                            <flux:button type="submit" variant="primary">{{ __('Reprendre et rembourser') }}</flux:button>
                        </div>
                    </form>
                    </div>
                @endif
            @endif
        </flux:modal>
    @endcan

    {{-- Article sur mesure --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showCustomModal" class="w-full max-w-lg">
            @if ($customProduct)
                <flux:heading class="mb-1">{{ __('Article sur mesure') }} — {{ $customProduct->model }}</flux:heading>
                <flux:text class="text-zinc-500">{{ __('Commandé chez :supplier selon sa soumission; jamais pris en stock.', ['supplier' => $customProduct->supplier->name]) }}</flux:text>

                <form wire:submit="addCustom" class="mt-6 space-y-4">
                    <flux:field>
                        <flux:label>{{ __('Spécifications') }}</flux:label>
                        <flux:textarea wire:model="customSpecifications" rows="3" :placeholder="__('Dimensions, tissu, couleur, options…')" />
                        <flux:error name="customSpecifications" />
                    </flux:field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Quantité') }}</flux:label>
                            <flux:input wire:model="customQuantity" type="number" min="1" />
                            <flux:error name="customQuantity" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('No de soumission (optionnel)') }}</flux:label>
                            <flux:input wire:model="customQuoteNumber" />
                            <flux:error name="customQuoteNumber" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Coût soumis') }}</flux:label>
                            <flux:input wire:model="customCost" inputmode="decimal" />
                            <flux:error name="customCost" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Prix vendant') }}</flux:label>
                            <flux:input wire:model="customPrice" inputmode="decimal" />
                            <flux:error name="customPrice" />
                        </flux:field>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <flux:button type="button" variant="ghost" wire:click="$set('showCustomModal', false)">{{ __('Annuler') }}</flux:button>
                        <flux:button type="submit" variant="primary">{{ __('Ajouter et commander') }}</flux:button>
                    </div>
                </form>
            @endif
        </flux:modal>
    @endcan

    {{-- Ajout d'un service --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showServiceModal" class="w-full max-w-lg">
            <flux:heading class="mb-1">{{ __('Ajouter un service') }}</flux:heading>

            <form wire:submit="addService" class="mt-6 space-y-4">
                <flux:field>
                    <flux:label>{{ __('Service') }}</flux:label>
                    <flux:select wire:model.live="serviceId">
                        <flux:select.option value="">{{ __('Choisir un service…') }}</flux:select.option>
                        @foreach ($this->getServices() as $service)
                            <flux:select.option :value="$service->id">{{ $service->name }}{{ $service->is_internal ? ' — '.__('interne') : '' }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="serviceId" />
                </flux:field>

                @if (filled($serviceId))
                    @php($offers = $this->getServiceOffers())
                    @if ($offers->isNotEmpty())
                        <flux:field>
                            <flux:label>{{ __('Fournisseur') }}</flux:label>
                            <flux:select wire:model.live="serviceSupplierId">
                                <flux:select.option value="">{{ __('Choisir un fournisseur…') }}</flux:select.option>
                                @foreach ($offers as $supplier)
                                    <flux:select.option :value="$supplier->id">{{ $supplier->name }} — {{ $supplier->pivot->selling_price->format() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="serviceSupplierId" />
                        </flux:field>
                    @else
                        <flux:text class="text-sm text-zinc-500">{{ __('Service rendu par le magasin.') }}</flux:text>
                        <flux:error name="serviceSupplierId" />
                    @endif

                    @php($productLines = $order->lines->reject(fn ($line) => $line->isService() || $line->isPart()))
                    @if ($productLines->isNotEmpty())
                        <flux:field>
                            <flux:label>{{ __('Pour le produit (optionnel)') }}</flux:label>
                            <flux:select wire:model.live="serviceProductLineId">
                                <flux:select.option value="">{{ __('Aucun') }}</flux:select.option>
                                @foreach ($productLines as $productLine)
                                    <flux:select.option :value="$productLine->id">{{ $productLine->product->model }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </flux:field>
                    @endif

                    <flux:field>
                        <flux:label>{{ __('Description') }}</flux:label>
                        <flux:input wire:model="serviceDescription" />
                        <flux:description>{{ __('Proposée par le service : précisez-la au besoin (étage, accès, particularités…).') }}</flux:description>
                        <flux:error name="serviceDescription" />
                    </flux:field>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:field>
                            <flux:label>{{ __('Quantité') }}</flux:label>
                            <flux:input wire:model="serviceQuantity" type="number" min="1" />
                            <flux:error name="serviceQuantity" />
                        </flux:field>

                        <flux:field>
                            <flux:label>{{ __('Prix vendant') }}</flux:label>
                            <flux:input wire:model="servicePrice" inputmode="decimal" />
                            <flux:error name="servicePrice" />
                        </flux:field>
                    </div>
                @endif

                <div class="flex justify-end gap-3 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showServiceModal', false)">{{ __('Annuler') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Ajouter') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    {{-- Produit défectueux --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showDefectiveModal" class="w-full max-w-lg">
            @if ($defectiveLine)
                <flux:heading class="mb-1">{{ __('Défectueux') }} — {{ $defectiveLine->product->model }} <span class="font-normal text-zinc-500">#{{ $defectiveLine->product_id }}</span></flux:heading>
                <flux:text class="text-zinc-500">{{ __(':count remis au client à :price $', ['count' => $defectiveLine->quantity, 'price' => $defectiveLine->unit_price->toDecimal()]) }}</flux:text>

                {{-- Une clé par étape : Livewire ne réutilise pas les champs d'une étape pour ceux d'une autre. --}}
                @if ($defectiveStep === 'choice')
                    <div wire:key="defective-step-choice">
                    <form wire:submit="continueDefective" class="mt-6 space-y-4">
                        <flux:field>
                            <flux:label>{{ __('Quantité défectueuse') }}</flux:label>
                            <flux:input wire:model="defectiveQuantity" type="number" min="1" :max="$defectiveLine->quantity" />
                            <flux:error name="defectiveQuantity" />
                        </flux:field>

                        <flux:radio.group wire:model.live="defectivePath" :label="__('Solution')">
                            <flux:radio value="part" :label="__('Commander une pièce de remplacement')" :description="__('Le produit reste chez le client; la pièce est ajoutée sans frais à la commande de :supplier.', ['supplier' => $defectiveLine->product->supplier->name])" />
                            <flux:radio value="return" :label="__('Reprendre le produit')" :description="__('Le produit passe en inventaire défectueux; le client reçoit un remplacement ou un remboursement sans frais.')" />
                        </flux:radio.group>

                        @if ($defectivePath === 'part')
                            <flux:field wire:key="defective-part">
                                <flux:label>{{ __('Pièce à commander') }}</flux:label>
                                <flux:input wire:model="defectivePart" :placeholder="__('No de pièce, description…')" />
                                <flux:error name="defectivePart" />
                            </flux:field>

                            <flux:field wire:key="defective-part-reason">
                                <flux:label>{{ __('Raison (optionnel)') }}</flux:label>
                                <flux:textarea wire:model="defectiveReason" rows="2" />
                                <flux:error name="defectiveReason" />
                            </flux:field>
                        @else
                            <flux:field wire:key="defective-return-reason">
                                <flux:label>{{ __('Raison du défaut') }}</flux:label>
                                <flux:textarea wire:model="defectiveReason" rows="3" />
                                <flux:error name="defectiveReason" />
                            </flux:field>

                            <flux:field>
                                <flux:label>{{ __('Photo') }}</flux:label>
                                <flux:input type="file" accept="image/*" disabled />
                                <flux:description>{{ __('Bientôt disponible.') }}</flux:description>
                            </flux:field>

                            <flux:radio.group wire:key="defective-outcome" wire:model.live="defectiveOutcome" :label="__('Le client veut')">
                                <flux:radio value="replace" :label="__('Un remplacement')" :description="__('Même produit au même prix, pris en stock ou commandé.')" />
                                <flux:radio value="refund" :label="__('Un remboursement sans frais')" />
                            </flux:radio.group>
                        @endif

                        <div class="flex justify-end gap-3 pt-2">
                            <flux:button type="button" variant="ghost" wire:click="$set('showDefectiveModal', false)">{{ __('Annuler') }}</flux:button>
                            <flux:button type="submit" variant="primary">
                                @if ($defectivePath === 'part')
                                    {{ __('Commander la pièce') }}
                                @elseif ($defectiveOutcome === 'refund')
                                    {{ __('Continuer vers le remboursement') }}
                                @else
                                    {{ __('Reprendre et remplacer') }}
                                @endif
                            </flux:button>
                        </div>
                    </form>
                    </div>
                @else
                    <div wire:key="defective-step-refund">
                    <dl class="mt-4 space-y-1 rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800">
                        <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Quantité reprise') }}</dt><dd>{{ $defectiveQuantity }}</dd></div>
                        <div class="flex justify-between font-semibold"><dt>{{ __('Remboursable') }}</dt><dd>{{ \App\Support\Money::of($defectiveRefundableCents)->format() }}</dd></div>
                    </dl>

                    <form wire:submit="confirmDefectiveRefund" class="mt-6 space-y-3">
                        @foreach ($defectiveRefunds as $index => $refund)
                            <div wire:key="defective-refund-{{ $index }}" class="flex flex-wrap items-start gap-2">
                                <div class="flex-1">
                                    <flux:select wire:model.live="defectiveRefunds.{{ $index }}.method_id">
                                        <flux:select.option value="">{{ __('Mode de remboursement…') }}</flux:select.option>
                                        @foreach ($this->getRefundMethods() as $method)
                                            <flux:select.option :value="$method['value']">{{ $method['label'] }}</flux:select.option>
                                        @endforeach
                                    </flux:select>
                                    <flux:error name="defectiveRefunds.{{ $index }}.method_id" />
                                </div>
                                <div class="w-32">
                                    <flux:input wire:model.live.blur="defectiveRefunds.{{ $index }}.amount" inputmode="decimal" />
                                    <flux:error name="defectiveRefunds.{{ $index }}.amount" />
                                </div>
                                @if (count($defectiveRefunds) > 1)
                                    <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removeDefectiveRefund({{ $index }})" :label="__('Retirer')" />
                                @endif
                                @if ((int) $refund['method_id'] === $this->cashMethodId())
                                    <flux:text class="w-full text-xs text-zinc-500">{{ __('À remettre en comptant (arrondi au 5 ¢) : :amount $', ['amount' => $this->roundedCash($refund['amount'])->toDecimal()]) }}</flux:text>
                                @endif
                            </div>
                        @endforeach

                        <div class="flex items-center justify-between">
                            <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addDefectiveRefund">{{ __('Ajouter un mode') }}</flux:button>
                            <flux:text class="text-sm">{{ __('Total remboursé : :amount $', ['amount' => $this->defectiveRefundsTotal()->toDecimal()]) }}</flux:text>
                        </div>

                        <flux:error name="defectiveRefunds" />

                        <div class="flex justify-between gap-3 pt-2">
                            <flux:button type="button" variant="ghost" icon="arrow-left" wire:click="backToDefectiveChoice">{{ __('Retour') }}</flux:button>
                            <flux:button type="submit" variant="primary">{{ __('Reprendre et rembourser') }}</flux:button>
                        </div>
                    </form>
                    </div>
                @endif
            @endif
        </flux:modal>
    @endcan

    {{-- Remboursement du crédit de la commande --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showCreditRefundModal" class="w-full max-w-lg">
            <flux:heading class="mb-1">{{ __('Rembourser le crédit') }}</flux:heading>
            <flux:text class="text-zinc-500">{{ __('Crédit de la commande : :amount $', ['amount' => $order->credit()->toDecimal()]) }}</flux:text>

            <form wire:submit="refundCredit" class="mt-6 space-y-3">
                @foreach ($creditRefunds as $index => $refund)
                    <div wire:key="credit-refund-{{ $index }}" class="flex flex-wrap items-start gap-2">
                        <div class="flex-1">
                            <flux:select wire:model.live="creditRefunds.{{ $index }}.method_id">
                                <flux:select.option value="">{{ __('Mode de remboursement…') }}</flux:select.option>
                                @foreach ($this->getRefundMethods() as $method)
                                    <flux:select.option :value="$method['value']">{{ $method['label'] }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="creditRefunds.{{ $index }}.method_id" />
                        </div>
                        <div class="w-32">
                            <flux:input wire:model.live.blur="creditRefunds.{{ $index }}.amount" inputmode="decimal" />
                            <flux:error name="creditRefunds.{{ $index }}.amount" />
                        </div>
                                @if ((int) $refund['method_id'] === $this->cashMethodId())
                                    <flux:text class="w-full text-xs text-zinc-500">{{ __('À remettre en comptant (arrondi au 5 ¢) : :amount $', ['amount' => $this->roundedCash($refund['amount'])->toDecimal()]) }}</flux:text>
                                @endif
                        @if (count($creditRefunds) > 1)
                            <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removeCreditRefund({{ $index }})" :label="__('Retirer')" />
                        @endif
                    </div>
                @endforeach

                <div class="flex items-center justify-between">
                    <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addCreditRefund">{{ __('Ajouter un mode') }}</flux:button>
                    <flux:text class="text-sm">{{ __('Total remboursé : :amount $', ['amount' => $this->creditRefundsTotal()->toDecimal()]) }}</flux:text>
                </div>

                <flux:error name="creditRefunds" />

                <div class="flex justify-end gap-3 pt-2">
                    <flux:button type="button" variant="ghost" wire:click="$set('showCreditRefundModal', false)">{{ __('Annuler') }}</flux:button>
                    <flux:button type="submit" variant="primary">{{ __('Rembourser') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endcan

    {{-- Ramassage --}}
    @can('customer_orders.edit')
        <flux:modal wire:model="showPickupModal" class="w-full max-w-2xl">
            <flux:heading class="mb-1">{{ __('Ramassage') }}</flux:heading>

            {{-- Une clé par étape : Livewire ne réutilise pas les champs d'une étape pour ceux d'une autre. --}}
            @if ($pickupStep === 'items')
                <div wire:key="pickup-step-items">
                <flux:text class="text-zinc-500">{{ __('Quantités remises au client (stock réservé seulement). Laissez à 0 pour encaisser un paiement sans ramassage.') }}</flux:text>

                @if (! $order->allowsPickup())
                    <flux:callout icon="truck" color="amber" class="mt-4">
                        <flux:callout.text>
                            {{ __('Les articles de ce magasin sont à l\'entrepôt de :warehouse : le client peut aller les y ramasser (la commande s\'ouvre là-bas), sinon utilisez Livraison ou Expédition. Vous pouvez encaisser un paiement.', ['warehouse' => $order->store->warehouse?->name]) }}
                        </flux:callout.text>
                    </flux:callout>
                @elseif ($pickupQuantities === [])
                    <flux:text class="mt-4 text-sm text-zinc-400">{{ __('Aucun article disponible à ramasser : vous pouvez encaisser un paiement.') }}</flux:text>
                @endif

                <form wire:submit="continueToPayment" class="mt-6 space-y-3">
                    @foreach ($order->lines->filter(fn ($line) => isset($pickupQuantities[$line->id])) as $line)
                        <div wire:key="pickup-{{ $line->id }}" class="flex items-start justify-between gap-3">
                            <div class="min-w-0 text-sm">
                                <div class="font-medium text-zinc-900 dark:text-white">
                                    {{ $line->label }}
                                    @if ($line->isPart())
                                        <flux:badge size="sm" color="amber" class="ms-1">{{ __('Pièce') }}</flux:badge>
                                    @else
                                        <span class="font-normal text-zinc-500">#{{ $line->product_id }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-zinc-400">
                                    {{ __('Disponible : :count', ['count' => $pickupAvailable[$line->id] ?? 0]) }} · {{ $line->unit_price->format() }}
                                    @if ($line->quantity_on_order > 0)
                                        · {{ __(':count encore en commande', ['count' => $line->quantity_on_order]) }}
                                    @endif
                                </div>
                            </div>
                            <div class="w-24">
                                <flux:input wire:model="pickupQuantities.{{ $line->id }}" type="number" min="0" :max="$pickupAvailable[$line->id] ?? 0" size="sm" />
                                <flux:error name="pickupQuantities.{{ $line->id }}" />
                            </div>
                        </div>
                    @endforeach

                    <flux:error name="pickupQuantities" />

                    <div class="flex justify-end gap-3 pt-2">
                        <flux:button type="button" variant="ghost" wire:click="$set('showPickupModal', false)">{{ __('Annuler') }}</flux:button>
                        <flux:button type="submit" variant="primary">{{ __('Continuer vers le paiement') }}</flux:button>
                    </div>
                </form>
                </div>
            @else
                <div wire:key="pickup-step-payment">
                <dl class="mt-4 space-y-1 rounded-lg bg-zinc-50 p-3 text-sm dark:bg-zinc-800">
                    <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Total de la commande') }}</dt><dd>{{ $order->total->format() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">{{ __('Déjà payé') }}</dt><dd>{{ $order->amount_paid->format() }}</dd></div>
                    <div class="flex justify-between font-semibold"><dt>{{ __('À encaisser maintenant') }}</dt><dd>{{ \App\Support\Money::of($pickupRequiredCents)->format() }}</dd></div>
                </dl>
                <flux:text class="mt-1 text-xs text-zinc-400">
                    {{ __('Articles remis payés à 100 %, dépôt de :percent % sur le reste, taxes incluses.', ['percent' => rtrim(rtrim(number_format(config('sales.deposit_percent'), 2), '0'), '.')]) }}
                </flux:text>

                <div class="mt-4 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                    @if ($order->promotion)
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <div class="flex items-center gap-2">
                                <flux:icon.receipt-percent class="h-4 w-4 text-green-600" />
                                <span>{{ __('Promotion appliquée :') }} <span class="font-medium">{{ $order->promotion->name }}</span></span>
                            </div>
                            <flux:button type="button" size="sm" variant="ghost" icon="x-mark" wire:click="removePromotion">{{ __('Retirer') }}</flux:button>
                        </div>
                    @else
                        @php($applicablePromotions = $this->getApplicablePromotions())
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-zinc-500">
                                {{ $applicablePromotions->isEmpty() ? __('Aucune promotion en vigueur pour ces produits.') : trans_choice(':count promotion s\'applique.|:count promotions s\'appliquent.', $applicablePromotions->count()) }}
                            </span>
                            <flux:button type="button" size="sm" icon="receipt-percent" wire:click="applyPromotion" :disabled="$applicablePromotions->isEmpty()">{{ __('Promotion') }}</flux:button>
                        </div>
                        @if ($choosingPromotion && $applicablePromotions->isNotEmpty())
                            <div class="mt-3 space-y-2">
                                <flux:text class="text-sm">{{ __('Plusieurs promotions s\'appliquent : laquelle ?') }}</flux:text>
                                @foreach ($applicablePromotions as $promotion)
                                    <flux:button type="button" size="sm" class="w-full justify-between" wire:key="promotion-choice-{{ $promotion->id }}" wire:click="applyPromotion({{ $promotion->id }})">
                                        {{ $promotion->name }} · {{ $promotion->discountLabel() }}
                                    </flux:button>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

                {{-- Entrée dans un champ valide la saisie sans confirmer le ramassage : seul le bouton confirme. --}}
                <form
                    wire:submit="confirmPickup"
                    class="mt-6 space-y-3"
                    x-on:keydown.enter="if ($event.target.tagName === 'INPUT') { $event.preventDefault(); $event.target.blur(); }"
                >
                    @if ($order->customer->credit_balance->isPositive())
                        <div class="flex items-start gap-2">
                            <div class="flex flex-1 items-center gap-2 text-sm">
                                <flux:icon.wallet class="h-4 w-4 text-green-600" />
                                <span>{{ __('Crédit client') }}</span>
                                <span class="text-zinc-400">{{ __('(disponible : :amount $)', ['amount' => $order->customer->credit_balance->toDecimal()]) }}</span>
                            </div>
                            <div class="w-32">
                                <flux:input wire:model.live.blur="pickupCredit" inputmode="decimal" />
                                <flux:error name="pickupCredit" />
                            </div>
                            @if (count($pickupPayments) > 1)
                                <div class="w-10"></div>
                            @endif
                        </div>
                    @endif

                    @foreach ($pickupPayments as $index => $payment)
                        <div wire:key="pickup-payment-{{ $index }}" class="flex flex-wrap items-start gap-2">
                            <div class="flex-1">
                                <flux:select wire:model.live="pickupPayments.{{ $index }}.method_id">
                                    <flux:select.option value="">{{ __('Mode de paiement…') }}</flux:select.option>
                                    @foreach ($this->getPaymentMethods() as $method)
                                        <flux:select.option :value="$method->id">{{ $method->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:error name="pickupPayments.{{ $index }}.method_id" />
                            </div>
                            {{-- En xs : pleine largeur, au-dessus de la ligne de paiement (sous la promotion). --}}
                            <flux:button type="button" icon="banknotes" wire:click="fillRemainingBalance({{ $index }})" class="max-sm:order-first max-sm:w-full">
                                {{ __('Solde restant') }}
                            </flux:button>
                            <div class="w-32">
                                <flux:input wire:model.live.blur="pickupPayments.{{ $index }}.amount" inputmode="decimal" />
                                <flux:error name="pickupPayments.{{ $index }}.amount" />
                            </div>
                            @if (count($pickupPayments) > 1)
                                <flux:button type="button" variant="ghost" icon="x-mark" wire:click="removePickupPayment({{ $index }})" :label="__('Retirer')" />
                            @endif

                            @if ((int) $payment['method_id'] === $this->cashMethodId())
                                <div class="flex w-full flex-wrap items-center gap-x-4 gap-y-2 rounded-lg bg-zinc-50 px-3 py-2 text-sm dark:bg-zinc-800">
                                    <span>{{ __('À percevoir (arrondi au 5 ¢) : :amount $', ['amount' => $this->roundedCash($payment['amount'])->toDecimal()]) }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="text-zinc-500">{{ __('Reçu') }}</span>
                                        <div class="w-28">
                                            <flux:input wire:model.live.debounce.400ms="pickupPayments.{{ $index }}.tendered" inputmode="decimal" size="sm" />
                                        </div>
                                    </div>
                                    <span class="font-semibold">{{ __('Monnaie à rendre : :amount $', ['amount' => $this->changeDue($index)->toDecimal()]) }}</span>
                                    <flux:error name="pickupPayments.{{ $index }}.tendered" />
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="flex items-center justify-between">
                        <flux:button type="button" size="sm" variant="ghost" icon="plus" wire:click="addPickupPayment">{{ __('Ajouter un mode de paiement') }}</flux:button>
                        <flux:text class="text-sm">{{ __('Total reçu : :amount $', ['amount' => $this->pickupPaymentsTotal()->toDecimal()]) }}</flux:text>
                    </div>

                    <flux:error name="pickupPayments" />

                    <div class="flex justify-between gap-3 pt-2">
                        <flux:button type="button" variant="ghost" icon="arrow-left" wire:click="backToPickupItems">{{ __('Retour') }}</flux:button>
                        <flux:button type="submit" variant="primary">{{ __('Terminer la transaction') }}</flux:button>
                    </div>
                </form>
                </div>
            @endif
        </flux:modal>
    @endcan

    <livewire:supplier-line-cancellation-request />

    <livewire:customer-form />

    @if (auth()->user()->can('customer_orders.edit') && auth()->user()->can('parts.view'))
        <livewire:part-picker />
    @endif
</div>
