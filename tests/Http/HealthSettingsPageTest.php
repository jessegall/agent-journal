<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Commands\RecordAgentActivity\RecordAgentActivityCommand;
use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\CommandStartCounter;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\CommandPlace;
use App\Engine\Health\Dto\CountedStart;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Events\HealthMeasureEvent;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Live\LiveGroup;
use App\Http\Pages\Settings\HealthSettingsPage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[TestSubject(HealthSettingsPage::class)]
final class HealthSettingsPageTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_the_section_lists_the_measures_by_their_state_with_what_belongs_to_an_alert_below_it(): void
    {
        $this->actingOwner();

        $this->showAlert(HealthMeasure::Memory, 120, new HealthCauseData('Tests', '3 GB'));
        $this->showAlert(HealthMeasure::Pages);

        $this->measure(HealthMeasure::Memory, 120);
        $this->measure(HealthMeasure::Processor, 95);
        $this->measure(HealthMeasure::Queue, 3);

        $response = $this->get(route('settings.health'));

        $response->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Health->value)
            ->where('sectionComponent.path', 'pages/settings/partials/Health')
            ->where('healthMeasures.isWell', false)
            ->has('healthMeasures.groups', 3)
            ->where('healthMeasures.groups.0.state', HealthStatus::Over->value)
            ->where('healthMeasures.groups.0.count', 1)
            ->where('healthMeasures.groups.0.measures.0.name', HealthMeasure::Memory->label())
            ->where('healthMeasures.groups.0.measures.0.isLed', false)
            ->where('healthMeasures.groups.0.measures.1.name', HealthMeasure::Pages->label())
            ->where('healthMeasures.groups.0.measures.1.isLed', true)
            ->where('healthMeasures.groups.1.state', HealthStatus::Near->value)
            ->where('healthMeasures.groups.1.measures.0.value', '95%')
            ->where('healthMeasures.groups.2.measures.0.value', '3')
            ->has('healthMeasures.groups.2.measures.0.points', 72)
            ->where('healthMeasures.groups.2.measures.0.points.71', 3)
            ->where('healthMeasures.groups.2.measures.0.points.0', null)
            ->missing('healthMeasure')
            ->etc());

        $listeners = json_encode($response->viewData('page')['liveProps']['healthMeasures'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.'.LiveGroup::nameOf(HealthMeasureEvent::class), $listeners);
    }

    public function test_a_measure_that_allows_none_says_so_in_words(): void
    {
        $this->actingOwner();

        $this->dispatch(new RecordHealthCommand([new HealthReading(HealthMeasure::SecondJournal, 0, 0)]));

        $this->get(route('settings.health'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasures.groups.0.measures.0.value', 'None')
            ->where('healthMeasures.groups.0.measures.0.limit', 'None allowed')
            ->etc());
    }

    public function test_alerts_that_are_over_stay_in_the_list(): void
    {
        $this->actingOwner();
        $this->showAlert(HealthMeasure::Queue);
        $this->measure(HealthMeasure::Queue, 3);

        $this->get(route('settings.health'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasures.isWell', true)
            ->has('healthMeasures.solved', 1)
            ->where('healthMeasures.solved.0.title', HealthMeasure::Queue->alertTitle())
            ->etc());
    }

    public function test_an_alert_kept_quiet_says_until_when(): void
    {
        $this->actingOwner();

        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->dispatch(new IgnoreHealthAlertCommand($alert->id));

        $this->get(route('settings.health'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasures.groups.0.state', HealthStatus::Ignored->value)
            ->where('healthMeasures.groups.0.measures.0.ignoredUntil', $alert->refresh()->ignored_until->get())
            ->where('health.alerts', [])
            ->etc());
    }

    public function test_the_section_lists_the_agents_by_the_commands_they_started_forty_to_a_page(): void
    {
        $this->travelTo('2026-12-31 12:00:01');

        $owner = $this->actingOwner()->actorId();
        $counter = $this->app->make(CommandStartCounter::class);

        foreach (range(1, 41) as $number) {
            $agent = (string) Str::ulid();
            $at = (float) now()->getTimestamp();

            $counter->keepActorPlace($agent, new CommandPlace(isOnJournal: true));

            $counter->count([new CountedStart((string) Str::ulid(), $agent, $at, (string) $number)]);
        }

        $counter->keepActorPlace($owner, new CommandPlace(isOnJournal: true));

        $counter->count(array_map(
            static fn (int $time): CountedStart => new CountedStart((string) Str::ulid(), $owner, now()->getTimestamp(), "{$time}"),
            range(1, 3),
        ));

        $this->travelTo('2026-12-31 12:01:01');

        $this->dispatch(new RecordAgentActivityCommand());

        $this->get(route('settings.health'))->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->has('agentActivity.items', 40)
            ->where('agentActivity.items.0.key', $owner)
            ->where('agentActivity.items.0.starts', 3)
            ->etc());

        $this->get(route('settings.health', ['activity' => 2]))->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page->has('agentActivity.items', 2)->etc(),
        );
    }

    public function test_only_an_owner_of_the_journal_opens_it(): void
    {
        $this->withExceptionHandling();
        $this->actor();

        $this->get(route('settings.health'))->assertNotFound();
    }
}
