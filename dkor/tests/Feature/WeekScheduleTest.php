<?php

use App\Enums\ScheduleStatus;
use App\Enums\ScheduleType;
use App\Livewire\WeekSchedule;
use App\Models\Holiday;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-11-18 10:00');
    Role::create(['name' => 'visiteur', 'label' => 'Visiteur', 'level' => 0, 'guard_name' => 'web']);
    $this->user = User::factory()->withRole('visiteur')->create();
    $this->actingAs($this->user);
});

it('affiche les quarts publiés de l\'usager pour la semaine en cours, du dimanche au samedi', function () {
    Schedule::factory()->forDate('2026-11-15')->published()->create(['user_id' => $this->user->id, 'start_time' => '08:00', 'end_time' => '16:00', 'break_minutes' => 30]);
    Schedule::factory()->forDate('2026-11-21')->published()->create(['user_id' => $this->user->id, 'start_time' => '09:15', 'end_time' => '17:00', 'notes' => 'Inventaire']);
    Schedule::factory()->forDate('2026-11-14')->published()->create(['user_id' => $this->user->id, 'start_time' => '06:45', 'end_time' => '12:00']);
    Schedule::factory()->forDate('2026-11-22')->published()->create(['user_id' => $this->user->id, 'start_time' => '07:45', 'end_time' => '12:00']);

    Livewire::test(WeekSchedule::class)
        ->assertSee('08:00 – 16:00')
        ->assertSee('7h30')
        ->assertSee('09:15 – 17:00')
        ->assertSee('Inventaire')
        ->assertDontSee('06:45')
        ->assertDontSee('07:45');
});

it('n\'affiche ni les brouillons ni les quarts des autres employés', function () {
    Schedule::factory()->forDate('2026-11-16')->withStatus(ScheduleStatus::Draft)->create(['user_id' => $this->user->id, 'start_time' => '10:30', 'end_time' => '18:00']);
    Schedule::factory()->forDate('2026-11-17')->published()->create(['start_time' => '11:30', 'end_time' => '19:00']);

    Livewire::test(WeekSchedule::class)
        ->assertDontSee('10:30')
        ->assertDontSee('11:30');
});

it('affiche les absences et les jours fériés', function () {
    Schedule::factory()->forDate('2026-11-19')->published()->absence(ScheduleType::Vacation)->create(['user_id' => $this->user->id]);
    Holiday::factory()->create(['date' => '2026-11-20', 'name' => 'Fête du magasin']);

    Livewire::test(WeekSchedule::class)
        ->assertSee(ScheduleType::Vacation->label())
        ->assertSee('Fête du magasin');
});

it('montre l\'horaire sur l\'accueil seulement avec la permission « Mon horaire »', function () {
    $this->get(route('home'))->assertOk()->assertDontSeeLivewire(WeekSchedule::class);

    $this->user->givePermissionTo('schedules.view');

    $this->get(route('home'))->assertOk()->assertSeeLivewire(WeekSchedule::class);
});
