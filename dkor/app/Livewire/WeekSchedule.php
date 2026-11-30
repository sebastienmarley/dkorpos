<?php

namespace App\Livewire;

use App\Models\Holiday;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Horaire de la semaine en cours (du dimanche au samedi) de l'usager, sur l'accueil. Comme « Mon horaire », seuls les
 * quarts publiés comptent : un brouillon n'est pas encore l'horaire de l'employé.
 */
class WeekSchedule extends Component
{
    /**
     * @return Collection<int, array{date: CarbonImmutable, schedule: ?Schedule, holiday: ?Holiday, duration: ?string}>
     */
    private function days(CarbonImmutable $start): Collection
    {
        $end = $start->addDays(6);

        $schedules = Schedule::query()
            ->bookable()
            ->where('user_id', auth()->id())
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<', $end->addDay()->toDateString())
            ->get()
            ->keyBy(fn (Schedule $schedule): string => substr($schedule->date, 0, 10));

        $holidays = Holiday::query()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy('date');

        return Collection::times(7, function (int $day) use ($start, $schedules, $holidays): array {
            $date = $start->addDays($day - 1);
            $schedule = $schedules->get($date->toDateString());

            return [
                'date' => $date,
                'schedule' => $schedule,
                'holiday' => $holidays->get($date->toDateString()),
                'duration' => $schedule !== null ? $this->duration($schedule) : null,
            ];
        });
    }

    /** Durée travaillée, pause déduite (« 7h30 »), ou null sans heures. */
    private function duration(Schedule $schedule): ?string
    {
        if ($schedule->start_time === null || $schedule->end_time === null) {
            return null;
        }

        $minutes = max(0, CarbonImmutable::parse($schedule->start_time)->diffInMinutes(CarbonImmutable::parse($schedule->end_time)) - $schedule->break_minutes);

        return sprintf('%dh%02d', intdiv((int) $minutes, 60), (int) $minutes % 60);
    }

    public function render(): View
    {
        $start = CarbonImmutable::today()->startOfWeek(CarbonImmutable::SUNDAY);

        return view('livewire.week-schedule', [
            'days' => $this->days($start),
            'startDate' => $start,
            'endDate' => $start->addDays(6),
        ]);
    }
}
