<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Enums\ContainerPurpose;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Http\Pages\Settings\ServicesSettingsPage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\Yaml\Yaml;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServicesSettingsPage::class)]
final class ServicesSettingsPageTest extends EngineTestCase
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

    public function test_the_section_lists_each_service_the_updater_reported_with_what_it_uses(): void
    {
        $this->writeReport(time());

        $this->actingOwner();

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Services->value)
            ->where('sectionComponent.path', 'pages/settings/partials/Services')
            ->has('services.engine', 2)
            ->where('services.engine.0.container', 'journal-fake-app-1')
            ->where('services.engine.0.logHref', route('settings.services.log', 'journal-fake-app-1'))
            ->where('services.engine.0.name', 'app')
            ->where('services.engine.0.role', __('core.pages.settings.services.roles.app'))
            ->where('services.engine.0.isRunning', true)
            ->where('services.engine.0.statusLabel', __('core.pages.settings.services.states.running'))
            ->where('services.engine.1.isRunning', false)
            ->where('services.engine.1.restarts', 3)
            ->where('services.engine.0.cpu', '2.15%')
            ->where('services.engine.0.memory', '312.4MiB')
            ->where('services.engine.1.cpu', null)
            ->where('services.staleNotice', null)
            ->missing('agentServices')
            ->missing('serviceLog')
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->has('agentServices.items', 0)
                ->etc())
            ->etc());
    }

    public function test_every_service_of_the_compose_files_says_what_it_is_for(): void
    {
        $services = array_merge(...array_map(
            static fn (string $file): array => Yaml::parseFile(base_path($file), Yaml::PARSE_CUSTOM_TAGS)['services'],
            ['compose.yaml', 'compose.override.yaml'],
        ));

        $silent = array_filter(
            array_keys($services),
            static fn (string $service): bool => new ReportedContainer($service, $service, 1, 'running', '', 0)
                ->role()
                ->isEmpty(),
        );

        $this->assertArrayHasKey('updater', $services);
        $this->assertSame([], array_values($silent));
    }

    public function test_a_probe_of_an_image_is_not_listed_beside_the_agent_containers(): void
    {
        $docker = new SeenDocker();

        $docker->startContainer(ContainerStart::shortLived('journal-agent', new EnvironmentVariableBag(), []));
        $docker->startContainer(ContainerStart::shortLived('journal-check', new EnvironmentVariableBag(), [])->asProbe());

        $this->app->instance(DockerService::class, $docker);

        $this->writeReport(time());

        $this->actingOwner();

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->has('agentServices.items', 1)
                ->where('agentServices.items.0.container', str_starts_with(?, 'journal-agent-'))
                ->etc())
            ->etc());
    }

    public function test_the_services_still_show_while_docker_is_down_and_the_containers_say_so(): void
    {
        $this->mock(DockerService::class)
            ->shouldReceive('containers')
            ->andThrow(new ConnectionException('Failed to connect to docker'));

        $this->writeReport(time());

        $this->actingOwner();

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('services.engine', 2)
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->has('agentServices.items', 0)
                ->where('agentServices.noAgentsTitle', __('core.pages.settings.services.labels.docker_down_title'))
                ->etc())
            ->etc());
    }

    public function test_a_container_running_an_agents_driver_names_that_agent_whatever_its_name(): void
    {
        $user = $this->actingOwner();
        $docker = new SeenDocker();
        $label = [ContainerStart::ACTOR_LABEL => $user->actorId()];

        $docker->startContainer(ContainerStart::shortLived('journal-driver', new EnvironmentVariableBag(), [])->withLabels($label));

        $this->app->instance(DockerService::class, $docker);

        $this->writeReport(time());

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->where('agentServices.items.0.owner', $this->app->make(ActorNameReader::class)->nameOf($user->actorId()))
                ->etc())
            ->etc());
    }

    public function test_a_container_is_shown_with_what_its_label_says_and_one_without_it_by_its_name(): void
    {
        $docker = new SeenDocker();

        foreach (ContainerPurpose::cases() as $purpose) {
            $docker->startContainer(new ContainerStart('image', "odd-{$purpose->value}", [])->withPurpose($purpose));
        }

        $docker->startContainer(new ContainerStart('image', 'journal-agent-old', []));
        $docker->startContainer(new ContainerStart('image', 'journal-login-old', []));

        $this->app->instance(DockerService::class, $docker);

        $this->writeReport(time());

        $this->actingOwner();

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->loadDeferredProps(fn (AssertableInertia $later) => $later
                ->where('agentServices.items', function (Collection $items): bool {
                    $this->assertSame([
                        'odd-agent' => ContainerPurpose::Agent->label(),
                        'odd-driver' => ContainerPurpose::Driver->label(),
                        'odd-sign-in' => ContainerPurpose::SignIn->label(),
                        'odd-docker' => ContainerPurpose::Docker->label(),
                        'odd-task' => ContainerPurpose::Task->label(),
                        'journal-agent-old' => ContainerPurpose::Agent->label(),
                        'journal-login-old' => ContainerPurpose::SignIn->label(),
                    ], array_column($items->all(), 'purpose', 'container'));

                    return true;
                })
                ->etc())
            ->etc());
    }

    public function test_the_first_load_of_the_page_asks_docker_nothing(): void
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        $this->writeReport(time());

        $this->actingOwner();

        $this->get(route('settings.services'))->assertOk();

        $this->assertSame(0, $docker->containerListings);
    }

    public function test_a_silent_updater_is_named_and_one_that_never_reported_too(): void
    {
        $this->actingOwner();

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('services.engine', 0)
            ->where('services.staleNotice', __('core.pages.settings.services.never_reported'))
            ->etc());

        $this->writeReport(time() - 300);

        $silentNotice = __('core.pages.settings.services.silent');

        $this->get(route('settings.services'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('services.staleNotice', $silentNotice)
            ->etc());
    }

    /**
     * Writes the updater's report of two containers, the second stopped after three restarts, with what the first uses,
     * at the time given.
     */
    private function writeReport(int $reportedAt): void
    {
        $report = "/journal-fake-app-1\tapp\t1\trunning\thealthy\t2026-12-15T02:33:51.19496546Z\t0\n"
            ."/journal-fake-web-1\tweb\t1\texited\t\t2026-12-14T21:41:02.071500809Z\t3\n";

        file_put_contents("{$this->folder}/reports/services", $report);
        file_put_contents("{$this->folder}/reports/usage", "journal-fake-app-1\t2.15%\t312.4MiB / 3.72GiB\n");
        file_put_contents("{$this->folder}/reports/reported", "{$reportedAt}\n");
    }
}
