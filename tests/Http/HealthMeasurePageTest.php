<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Http\Health\HealthActionAddress;
use App\Http\Pages\Settings\HealthMeasurePage;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[TestSubject(HealthMeasurePage::class)]
final class HealthMeasurePageTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_the_panel_shows_the_measure_with_its_causes_and_what_is_slower_because_of_it(): void
    {
        $this->actingOwner();

        $alert = $this->showAlert(HealthMeasure::Memory, 120, new HealthCauseData('Tests', '3 GB'));

        $this->showAlert(HealthMeasure::Pages);

        $this->measure(HealthMeasure::Memory, 120, new HealthCauseData('Tests', '3 GB'));

        $address = route('settings.health.show', HealthMeasure::Memory);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('settings/Index')
            ->where('panel.heading', HealthMeasure::Memory->label())
            ->where('panel.component.path', 'pages/settings/partials/HealthMeasurePanel')
            ->where('healthMeasures.groups.0.measures.0.isOpen', true)
            ->where('healthMeasure.measure.measure', HealthMeasure::Memory->value)
            ->where('healthMeasure.causes.0.name', 'Tests')
            ->has('healthMeasure.slowed', 1)
            ->where('healthMeasure.slowed.0.name', HealthMeasure::Pages->label())
            ->where('healthMeasure.lead', null)
            ->where('healthMeasure.ignoreHref', HealthActionAddress::ignore($alert))
            ->where('healthMeasure.resumeHref', null)
            ->has('healthMeasure.pointValues', 72)
            ->etc());

        $address = route('settings.health.show', HealthMeasure::Pages);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasure.lead.name', HealthMeasure::Memory->alertTitle())
            ->where('healthMeasure.ignoreHref', null)
            ->etc());
    }

    public function test_the_alert_on_dockers_priority_offers_a_restart_where_the_journal_can_restart_it(): void
    {
        $this->actingOwner();
        $updates = sys_get_temp_dir().'/journal-priority-'.bin2hex(random_bytes(4));
        config(['journal.updates.folder' => $updates]);
        File::ensureDirectoryExists("{$updates}/reports");

        $this->showAlert(HealthMeasure::DockerPriority, 120);
        $this->measure(HealthMeasure::DockerPriority, 120);

        $address = route('settings.health.show', HealthMeasure::DockerPriority);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasure.restart', null)
            ->etc());

        File::put("{$updates}/reports/docker-app", "orbstack\n");
        File::put("{$updates}/reports/docker-projects", "journal\nwebshop\n");

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasure.restart.projects', ['journal', 'webshop'])
            ->has('healthMeasure.restart.href')
            ->etc());

        File::deleteDirectory($updates);
    }

    public function test_a_second_journal_is_a_cause_of_the_alert_and_not_slowed_down_by_it(): void
    {
        $this->actingOwner();

        $this->showAlert(HealthMeasure::Memory);
        $this->showAlert(HealthMeasure::SecondJournal, 120, new HealthCauseData('Other journals', 'journal-copy'));

        $this->measure(HealthMeasure::Memory, 120);

        $address = route('settings.health.show', HealthMeasure::Memory);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('healthMeasure.causes.0.value', 'journal-copy')
            ->where('healthMeasure.slowed', [])
            ->etc());
    }

    public function test_an_owner_keeps_an_alert_quiet_and_shows_it_again_from_the_panel(): void
    {
        $this->actingOwner();

        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->post(HealthActionAddress::ignore($alert))->assertRedirect();

        $this->assertTrue($alert->refresh()->isIgnored());

        $this->get(route('settings.health.show', HealthMeasure::Queue))->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('healthMeasure.ignoreHref', null)
                ->where('healthMeasure.resumeHref', HealthActionAddress::resume($alert))
                ->etc(),
        );

        $this->post(HealthActionAddress::resume($alert))->assertRedirect();

        $this->assertFalse($alert->refresh()->isIgnored());
    }

    public function test_once_nothing_measures_the_bar_and_the_panel_name_the_service(): void
    {
        $this->actingOwner();

        $this->measure(HealthMeasure::Queue, 10);
        $this->travel(12)->minutes();

        $address = route('settings.health.show', HealthMeasure::Rounds);

        $this->get($address)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->has('health.alerts', 1)
            ->where('health.alerts.0.title', 'Health checks stopped')
            ->where('health.alerts.0.valueOfTotal', '12 min')
            ->where('health.alerts.0.cause', 'The service background isn\'t running')
            ->where('health.alerts.0.ignoreHref', null)
            ->where('healthMeasures.isWell', false)
            ->has('healthMeasures.groups', 1)
            ->where('healthMeasure.causes.0.name', 'The service background isn\'t running')
            ->etc());
    }

    public function test_someone_who_does_not_own_the_journal_changes_nothing(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->post(HealthActionAddress::ignore($alert));

        $this->assertFalse($alert->refresh()->isIgnored());
    }

    public function test_the_panel_closes_for_a_measure_there_is_not_or_that_is_not_read(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->get(route('settings.health.show', 'wishes'))->assertRedirect(route('settings.health'));
        $this->get(route('settings.health.show', HealthMeasure::Queue))->assertRedirect(route('settings.health'));

        $this->measure(HealthMeasure::Queue, 3);
        $this->get(route('settings.health.show', HealthMeasure::Queue))->assertOk();
    }
}
