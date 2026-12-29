<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Http\Pages\Settings\ServiceLogPage;
use App\Http\Requests\SettingServiceLogRequest;
use App\Http\Screens\Attributes\ChildScreen;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceLogPage::class)]
final class ServiceLogPageTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        mkdir("{$this->folder}/reports/logs", 0777, true);

        config(['journal.updates.folder' => $this->folder]);

        $this->app->instance(DockerService::class, new SeenDocker());
    }

    public function test_the_log_of_the_container_the_address_names_opens_in_the_panel_beside_the_services(): void
    {
        file_put_contents("{$this->folder}/reports/logs/journal-fake-app-1", "2026-12-15T18:19:23.567393182Z   200    GET /up\nstarting\n");

        $this->actingOwner();

        $this->get(route('settings.services.log', 'journal-fake-app-1'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'log')
            ->where('panel.component.path', 'pages/settings/partials/ServiceLogPanel')
            ->where('panel.closeHref', route('settings.services'))
            ->where('panel.heading', ChildScreen::of(ServiceLogPage::class)->label())
            ->has('panel.tabs', 1)
            ->missing('serviceLog')
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->where('serviceLog.container', 'journal-fake-app-1')
                ->has('serviceLog.lines', 2)
                ->where('serviceLog.lines.0.time', '2026-12-15T18:19:23.567393182Z')
                ->where('serviceLog.lines.1.time', null)
                ->where('serviceLog.note', null)
                ->etc())
            ->where('sectionGroups.2.links.2.isCurrent', true)
            ->etc());
    }

    public function test_a_line_shows_without_the_colour_codes_its_service_printed(): void
    {
        file_put_contents("{$this->folder}/reports/logs/journal-fake-web-1", "2026-12-15T18:19:23.567393182Z \e[34mINFO\e[0m\n");

        $this->actingOwner();

        $this->get(route('settings.services.log', 'journal-fake-web-1'))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->where('serviceLog.lines.0.text', 'INFO')
                ->etc())
            ->etc());
    }

    public function test_the_log_of_a_probe_of_an_image_is_empty(): void
    {
        $docker = new SeenDocker();

        $docker->output = 'printed by a check';

        $probe = $docker->startContainer(ContainerStart::shortLived('journal-check', new EnvironmentVariableBag(), [])->asProbe());

        $this->app->instance(DockerService::class, $docker);

        $this->actingOwner();

        $values = [
            'container' => $probe->name,
            SettingServiceLogRequest::AGENT => '1',
        ];

        $inspections = $docker->inspectionCount;

        $this->get(route('settings.services.log', $values))->assertOk();

        $this->assertSame($inspections, $docker->inspectionCount);
        $this->assertSame(0, $docker->containerListings);

        $this->get(route('settings.services.log', $values))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->has('serviceLog.lines', 0)
                ->etc())
            ->etc());
    }

    public function test_a_log_that_cannot_be_read_from_docker_says_so(): void
    {
        $docker = new SeenDocker();
        $docker->isUnreachable = true;
        $this->app->instance(DockerService::class, $docker);

        $this->actingOwner();

        $values = [
            'container' => 'journal-agent-gone',
            SettingServiceLogRequest::AGENT => '1',
        ];

        $this->get(route('settings.services.log', $values))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->has('serviceLog.lines', 0)
                ->where('serviceLog.note', __('core.pages.settings.services.log_failed'))
                ->etc())
            ->etc());
    }

    public function test_a_container_name_with_wrong_characters_is_refused(): void
    {
        $this->actingOwner();
        $this->withExceptionHandling();

        $this->get('/settings/services/bad%20name')->assertRedirect();
    }
}
