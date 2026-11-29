<div class="mt-6 overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
    <button type="button" wire:click="toggle" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-start" aria-expanded="{{ $open ? 'true' : 'false' }}">
        <flux:heading size="sm">{{ __('Écritures au grand livre') }}</flux:heading>
        <flux:icon :name="$open ? 'chevron-up' : 'chevron-down'" variant="mini" class="text-zinc-400" />
    </button>

    @if ($open)
        <div class="border-t border-zinc-200 dark:border-zinc-700">
            @if ($entries->isNotEmpty())
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column class="max-sm:hidden">{{ __('Date') }}</flux:table.column>
                        <flux:table.column class="max-sm:hidden">{{ __('Description') }}</flux:table.column>
                        <flux:table.column>{{ __('Compte') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Débit') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Crédit') }}</flux:table.column>
                    </flux:table.columns>

                    <flux:table.rows>
                        @foreach ($entries as $entry)
                            @foreach ($entry->lines as $line)
                                <flux:table.row :key="'entry-'.$entry->id.'-'.$line->id" :class="$loop->first && ! $loop->parent->first ? 'border-t-2 border-zinc-200 dark:border-zinc-700' : ''">
                                    <flux:table.cell class="max-sm:hidden tabular-nums">{{ $loop->first ? $entry->posted_on->format('Y-m-d') : '' }}</flux:table.cell>
                                    <flux:table.cell class="max-sm:hidden">
                                        @if ($loop->first)
                                            <div class="max-w-72 truncate" title="{{ $entry->description }}">{{ $entry->description }}</div>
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
                                </flux:table.row>
                            @endforeach
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @else
                <flux:text class="px-4 py-3 text-sm text-zinc-400">{{ __('Aucune écriture au grand livre pour ce document : il a été passé avant la mise en service du grand livre, ou il ne change pas encore la situation financière.') }}</flux:text>
            @endif
        </div>
    @endif
</div>
