<div class="sm:p-6">
    <div class="mb-6 flex items-center gap-2">
        <flux:heading level="1" size="xl">{{ __('Comptes à payer') }}</flux:heading>
        <flux:tooltip :content="__('Factures fournisseur qui ont un solde dû, par fournisseur. Un paiement se répartit sur une ou plusieurs factures; il s\'annule, mais ne se supprime pas.')">
            <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
        </flux:tooltip>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="w-full sm:w-72">
            <flux:select wire:model.live="supplierFilter">
                <flux:select.option value="">{{ __('Tous les fournisseurs') }}</flux:select.option>
                @foreach ($suppliers as $supplier)
                    <flux:select.option :value="$supplier->id">{{ $supplier->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <flux:text class="font-medium">{{ __('Total dû (CAD) : :total', ['total' => $totalCad->format()]) }}</flux:text>
            @if ($invoicesBySupplier->isNotEmpty())
                <flux:button size="sm" icon="arrow-down-tray" wire:click="export">{{ __('Exporter CSV') }}</flux:button>
            @endif
        </div>
    </div>

    @forelse ($invoicesBySupplier as $supplierInvoices)
        @php($supplier = $supplierInvoices->first()->supplier)
        <div wire:key="supplier-{{ $supplier->id }}" class="mb-6 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center justify-between gap-4 border-b border-zinc-200 px-4 py-3 dark:border-zinc-700">
                <flux:heading size="lg">{{ $supplier->name }} <span class="text-sm font-normal text-zinc-500">· {{ $supplier->currency?->code ?? 'CAD' }}</span></flux:heading>
                @can('supplier_payments.create')
                    <flux:button size="sm" variant="primary" icon="banknotes" wire:click="openPayment({{ $supplier->id }})">{{ __('Payer') }}</flux:button>
                @endcan
            </div>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Facture') }}</flux:table.column>
                    <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                    <flux:table.column class="max-sm:hidden">{{ __('Escompte') }}</flux:table.column>
                    <flux:table.column align="end" class="max-md:hidden">{{ __('Montant net') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Solde dû') }}</flux:table.column>
                    <flux:table.column />
                    <flux:table.column />
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($supplierInvoices as $invoice)
                        <x-table.row-link :key="'invoice-'.$invoice->id" :href="$canViewInvoices ? route('accounting.invoices.show', $invoice) : null">
                            <flux:table.cell variant="strong">
                                @if ($canViewInvoices)
                                    <flux:link :href="route('accounting.invoices.show', $invoice)" wire:navigate>{{ $invoice->invoice_number }}</flux:link>
                                @else
                                    {{ $invoice->invoice_number }}
                                @endif
                                <div class="text-xs font-normal text-zinc-400 sm:hidden">{{ $invoice->invoice_date->format('Y-m-d') }}</div>
                                @if ($invoice->discountAvailableOn(today()) && $invoice->discount_due_date->lte($warningDate))
                                    <flux:badge color="amber" size="sm" class="sm:hidden">{{ __('Escompte d\'ici le :date', ['date' => $invoice->discount_due_date->format('Y-m-d')]) }}</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell class="max-sm:hidden tabular-nums">{{ $invoice->invoice_date->format('Y-m-d') }}</flux:table.cell>
                            <flux:table.cell class="max-sm:hidden">
                                @if ($invoice->discountAvailableOn(today()))
                                    @if ($invoice->discount_due_date->lte($warningDate))
                                        <flux:badge color="amber" size="sm">{{ __(':amount d\'ici le :date', ['amount' => $invoice->discount_amount->format(), 'date' => $invoice->discount_due_date->format('Y-m-d')]) }}</flux:badge>
                                    @else
                                        <flux:text class="text-sm">{{ __(':amount d\'ici le :date', ['amount' => $invoice->discount_amount->format(), 'date' => $invoice->discount_due_date->format('Y-m-d')]) }}</flux:text>
                                    @endif
                                @endif
                            </flux:table.cell>
                            <flux:table.cell align="end" class="max-md:hidden tabular-nums">{{ $invoice->netTotal()->format() }}</flux:table.cell>
                            <flux:table.cell align="end" variant="strong" class="tabular-nums">{{ $invoice->balanceDue()->format() }}</flux:table.cell>
                            <flux:table.cell align="end">
                                @can('supplier_payments.create')
                                    @if (! $postedInvoiceIds->has($invoice->id) && $invoice->activeAllocations()->isEmpty())
                                        <flux:tooltip :content="__('Facture d\'avant le grand livre, déjà payée ailleurs : elle n\'a pas d\'écriture à solder.')">
                                            <flux:button size="xs" variant="ghost" icon="check" wire:click="markPaidOutside({{ $invoice->id }})" wire:confirm="{{ __('Marquer la facture :number payée hors de l\'application ?', ['number' => $invoice->invoice_number]) }}"><span class="max-sm:hidden">{{ __('Payée ailleurs') }}</span></flux:button>
                                        </flux:tooltip>
                                    @endif
                                @endcan
                            </flux:table.cell>
                        </x-table.row-link>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        </div>
    @empty
        <div class="flex flex-col items-center gap-2 rounded-xl border border-zinc-200 bg-white py-12 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <flux:icon name="check-circle" class="h-8 w-8 text-zinc-300" />
            <flux:text class="text-zinc-400">{{ __('Aucune facture à payer.') }}</flux:text>
        </div>
    @endforelse

    <flux:heading size="lg" class="mb-3 mt-10">{{ __('Paiements récents') }}</flux:heading>

    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
        <flux:table>
            <flux:table.columns>
                <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                <flux:table.column>{{ __('Fournisseur') }}</flux:table.column>
                <flux:table.column class="max-md:hidden">{{ __('Mode') }}</flux:table.column>
                <flux:table.column class="max-lg:hidden">{{ __('Factures') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Montant') }}</flux:table.column>
                <flux:table.column align="end" class="max-sm:hidden">{{ __('Déboursé (CAD)') }}</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>
            <flux:table.rows>
                @forelse ($payments as $payment)
                    <flux:table.row :key="'payment-'.$payment->id">
                        <flux:table.cell class="max-sm:hidden tabular-nums">{{ $payment->paid_on->format('Y-m-d') }}</flux:table.cell>
                        <flux:table.cell>
                            <div class="max-w-40 truncate lg:max-w-56" title="{{ $payment->supplier->name }}">{{ $payment->supplier->name }}</div>
                            <div class="text-xs text-zinc-400 md:hidden">{{ $payment->paid_on->format('Y-m-d') }} · {{ $payment->method->name }}{{ $payment->reference ? ' · '.$payment->reference : '' }}</div>
                        </flux:table.cell>
                        <flux:table.cell class="max-md:hidden">
                            {{ $payment->method->name }}{{ $payment->reference ? ' · '.$payment->reference : '' }}
                            <flux:text class="text-xs text-zinc-400">{{ $payment->account->code }} — {{ $payment->account->name }}</flux:text>
                        </flux:table.cell>
                        <flux:table.cell class="max-lg:hidden">
                            @foreach ($payment->allocations as $allocation)
                                @if ($canViewInvoices)
                                    <flux:link :href="route('accounting.invoices.show', $allocation->invoice)" wire:navigate>{{ $allocation->invoice->invoice_number }}</flux:link>{{ $loop->last ? '' : ',' }}
                                @else
                                    {{ $allocation->invoice->invoice_number }}{{ $loop->last ? '' : ',' }}
                                @endif
                            @endforeach
                        </flux:table.cell>
                        <flux:table.cell align="end" class="tabular-nums">{{ $payment->amount->format() }} {{ $payment->supplier->currency?->code ?? 'CAD' }}</flux:table.cell>
                        <flux:table.cell align="end" class="max-sm:hidden tabular-nums">{{ $payment->amount_cad->format() }}</flux:table.cell>
                        <flux:table.cell align="end">
                            @if ($payment->isCancelled())
                                <flux:tooltip :content="$payment->cancellation_reason">
                                    <flux:badge color="red" size="sm">{{ __('Annulé') }}</flux:badge>
                                </flux:tooltip>
                            @else
                                @can('supplier_payments.create')
                                    <flux:button size="xs" variant="ghost" icon="x-mark" wire:click="openCancel({{ $payment->id }})"><span class="max-sm:hidden">{{ __('Annuler') }}</span></flux:button>
                                @endcan
                            @endif
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="7" class="py-8 text-center">
                            <flux:text class="text-zinc-400">{{ __('Aucun paiement.') }}</flux:text>
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <flux:modal wire:model="showPayment" class="w-full max-w-3xl">
        <form wire:submit="savePayment" class="space-y-4">
            <flux:heading>{{ __('Paiement à :supplier', ['supplier' => $paymentSupplier?->name]) }}</flux:heading>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model.live="paidOn" type="date" :label="__('Date du paiement')" required />
                <flux:select wire:model="methodId" :label="__('Mode')">
                    @foreach ($methods as $paymentMethod)
                        <flux:select.option :value="$paymentMethod->id">{{ $paymentMethod->name }} ({{ $paymentMethod->cashAccount()->code }} — {{ $paymentMethod->cashAccount()->name }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="reference" :label="__('Référence (n° de chèque, de virement…)')" />
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Facture') }}</flux:table.column>
                    <flux:table.column align="end">
                        <span class="inline-flex items-center gap-1.5">
                            {{ __('Solde dû') }}
                            <flux:tooltip :content="__('Cliquez sur un solde dû pour le payer au complet, escompte compris s\'il s\'applique encore.')">
                                <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
                            </flux:tooltip>
                        </span>
                    </flux:table.column>
                    <flux:table.column>{{ __('Montant payé') }}</flux:table.column>
                    <flux:table.column>{{ __('Escompte') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @foreach ($paymentInvoices as $invoice)
                        <flux:table.row :key="'pay-'.$invoice->id">
                            <flux:table.cell>
                                {{ $invoice->invoice_number }}
                                <flux:text class="text-xs text-zinc-400">{{ $invoice->invoice_date->format('Y-m-d') }}</flux:text>
                            </flux:table.cell>
                            <flux:table.cell align="end">
                                <flux:button size="xs" variant="ghost" wire:click="payInFull({{ $invoice->id }})">{{ $invoice->balanceDue()->format() }}</flux:button>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:input wire:model="amounts.{{ $invoice->id }}" type="number" min="0" step="0.01" size="sm" class="w-32" />
                            </flux:table.cell>
                            <flux:table.cell>
                                @if ($invoice->discount_amount->isPositive() && $invoice->discount_due_date)
                                    <flux:checkbox wire:model="discounts.{{ $invoice->id }}" :label="__(':amount (d\'ici le :date)', ['amount' => $invoice->discount_amount->format(), 'date' => $invoice->discount_due_date->format('Y-m-d')])" />
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
            <flux:error name="amounts" />

            @if ($paymentSupplier && $paymentSupplier->conversionRate() !== '1')
                <flux:field class="max-w-xs">
                    <flux:label class="gap-1.5">
                        {{ __('Montant déboursé (CAD)') }}
                        <flux:tooltip :content="__('Ce qui a réellement quitté le compte. L\'écart avec le taux des factures va au gain ou perte de change.')">
                            <flux:icon name="information-circle" variant="mini" class="text-zinc-400" />
                        </flux:tooltip>
                    </flux:label>
                    <flux:input wire:model="amountCad" type="number" min="0" step="0.01" required />
                    <flux:error name="amountCad" />
                </flux:field>
            @endif

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showPayment', false)">{{ __('Annuler') }}</flux:button>
                <flux:button type="submit" variant="primary">{{ __('Enregistrer le paiement') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal wire:model="showCancel" class="w-full max-w-md">
        <form wire:submit="cancelPayment" class="space-y-4">
            <flux:heading>{{ __('Annuler le paiement') }}</flux:heading>
            <flux:text class="text-zinc-500">{{ __('Les factures redeviennent dues et l\'écriture du paiement est renversée.') }}</flux:text>
            <flux:textarea wire:model="cancellationReason" :label="__('Raison')" rows="2" required />

            <div class="flex justify-end gap-3 pt-2">
                <flux:button type="button" variant="ghost" wire:click="$set('showCancel', false)">{{ __('Retour') }}</flux:button>
                <flux:button type="submit" variant="danger">{{ __('Annuler le paiement') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
