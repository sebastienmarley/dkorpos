<section>
    <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="lg">{{ __('Mon horaire de la semaine') }}</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-500">
                {{ ucfirst($startDate->translatedFormat('d F')) }} – {{ $endDate->translatedFormat('d F Y') }}
            </flux:text>
        </div>
        <flux:button size="sm" variant="ghost" icon="calendar-days" :href="route('schedules.index')" wire:navigate>
            {{ __('Voir mon horaire') }}
        </flux:button>
    </div>

    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
        @foreach ($days as $day)
            @php($schedule = $day['schedule'])
            <div wire:key="week-day-{{ $day['date']->toDateString() }}" @class([
                'rounded-xl border bg-white p-3 shadow-sm dark:bg-zinc-900',
                'border-blue-400 ring-1 ring-blue-400 dark:border-blue-500 dark:ring-blue-500' => $day['date']->isToday(),
                'border-zinc-200 dark:border-zinc-700' => ! $day['date']->isToday(),
                'opacity-60' => ! $schedule,
            ])>
                <div class="flex items-center justify-between gap-1">
                    <flux:text class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ ucfirst($day['date']->translatedFormat('D d')) }}</flux:text>
                    @if ($day['date']->isToday())
                        <flux:badge size="sm" color="blue">{{ __("Aujourd'hui") }}</flux:badge>
                    @endif
                </div>

                @if ($day['holiday'])
                    <flux:badge size="sm" color="violet" class="mt-1 max-w-full truncate">{{ $day['holiday']->name }}</flux:badge>
                @endif

                <div class="mt-2">
                    @if (! $schedule)
                        <flux:text class="text-sm text-zinc-400">{{ __('Congé') }}</flux:text>
                    @elseif ($schedule->type->isAbsence())
                        <flux:badge size="sm" :color="$schedule->type->color()">{{ $schedule->type->label() }}</flux:badge>
                    @else
                        <div class="text-base font-semibold tabular-nums text-zinc-900 dark:text-white">
                            {{ $schedule->start_time ?? '—' }} – {{ $schedule->end_time ?? '—' }}
                        </div>
                        @if ($day['duration'])
                            <flux:text class="text-xs text-zinc-500">{{ $day['duration'] }}@if ($schedule->type !== \App\Enums\ScheduleType::Work) · {{ $schedule->type->label() }}@endif</flux:text>
                        @endif
                    @endif

                    @if ($schedule?->notes)
                        <flux:text class="mt-1 truncate text-xs text-zinc-400" :title="$schedule->notes">{{ $schedule->notes }}</flux:text>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
