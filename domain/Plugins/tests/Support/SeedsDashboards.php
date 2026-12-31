<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Data\CheckCoverageData;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\PluginToolContainer;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;

/**
 * Switches on a plugin with a dashboard, and has its command print what a test gives.
 *
 * @phpstan-require-extends PluginPageTestCase
 */
trait SeedsDashboards
{
    use ScansWithImage;

    /**
     * What each container was started with, in order.
     *
     * @var list<ContainerStart>
     */
    protected array $started = [];

    /**
     * The plugin with a dashboard and two tools a button of it can run, switched on for a project with a folder.
     *
     * @param  array<string, mixed>  $fields  in place of those of the dashboard
     * @return ProjectPluginResource
     */
    protected function choiceWithDashboard(array $fields = []): ProjectPluginResource
    {
        $permissions = ['project.read', 'checks.run', 'checks.run-image', 'dashboard.show', 'tools.run'];

        $release = $this->approvedImport($this->owner, '1.0.0', $permissions, [
            'manifestVersion' => 2,
            'checker' => self::SCANNER_CHECKER,
            'tools' => [
                [
                    'id' => 'check',
                    'title' => 'Check',
                    'description' => 'Checks the project.',
                    'input' => ['type' => 'object'],
                    'runs' => 'process',
                    'command' => ['lines', 'scan', '{project}'],
                ],
                [
                    'id' => 'explain',
                    'title' => 'Explain',
                    'description' => 'Explains a rule.',
                    'input' => [
                        'type' => 'object',
                        'properties' => ['rule' => ['type' => 'string']],
                    ],
                    'runs' => 'now',
                    'command' => ['sh', 'tools/explain.sh', '{input}'],
                ],
            ],
            'dashboard' => [
                'title' => 'Words',
                'command' => ['sh', 'tools/dashboard.sh', '{input}'],
                ...$fields,
            ],
        ]);

        return $this->switchedOnFor($this->projectWithCheckout(), $release);
    }

    /**
     * Has every container a dashboard is made in end as this one from now on. A check finds one file in the project, and its
     * scan passes.
     */
    protected function commandEnds(ContainerResult $result): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $copied = new ContainerResult(new Some(0), "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $containers->method('run')->willReturnCallback(
            function (ShortLivedContainer $container) use ($copied, $result): ContainerResult {
                $isScan = $container->start->command === ['lines', 'scan', '/project'];

                if ($isScan) {
                    return self::printedResult(new CheckReport(CheckRunState::Passed, [], CheckCoverageData::from([])));
                }

                if (! in_array($container->start->image, [self::SCANNER, PluginToolContainer::IMAGE], true)) {
                    return $copied;
                }

                $this->started[] = $container->start;

                return $result;
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $docker = $this->createStub(DockerService::class);
        $docker->method('inspectVolume')->willReturn(new None());
        $docker->method('inspectImage')->willReturn(new None());
        $docker->method('machineCapacity')->willReturn(MachineCapacityData::from([
            'NCPU' => 8,
            'MemTotal' => 8_000_000_000,
        ]));

        $this->app->instance(DockerService::class, $docker);
    }

    /**
     * Has the command print a dashboard with one page of this title.
     */
    protected function commandPrints(string $title): void
    {
        $this->commandEnds(new ContainerResult(new Some(0), (string) json_encode([
            'version' => 1,
            'start' => 'overview',
            'pages' => [
                'overview' => [
                    'title' => $title,
                    'blocks' => [[
                        'type' => 'text',
                        'text' => 'All is well.',
                    ]],
                ],
            ],
        ])));
    }

    /**
     * A plugin with two tools that shows the blocks on its dashboard.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return ProjectPluginResource
     */
    protected function choiceWithButtons(array $blocks): ProjectPluginResource
    {
        $choice = $this->choiceWithDashboard();

        $this->commandEnds(new ContainerResult(new Some(0), (string) json_encode([
            'version' => 1,
            'start' => 'overview',
            'pages' => ['overview' => [
                'title' => 'Overview',
                'blocks' => $blocks,
            ]],
        ])));

        $this->dispatch(new MakeDashboardCommand($choice->pluginId, $choice->id));

        $this->started = [];

        return $choice;
    }

    /**
     * The dashboard of the choice as it is stored now.
     */
    protected function dashboardOf(ProjectPluginResource $choice): PluginDashboard
    {
        return Plugin::query()
            ->findOrFail($choice->pluginId)
            ->dashboards()
            ->where('project_plugin_id', $choice->id)
            ->firstOrFail();
    }
}
