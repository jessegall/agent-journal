<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\Some;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;

/**
 * Switches on a plugin with a dashboard, and has its command print what a test gives.
 *
 * @phpstan-require-extends PluginPageTestCase
 */
trait SeedsDashboards
{
    /**
     * What each container was started with, in order.
     *
     * @var list<ContainerStart>
     */
    protected array $started = [];

    /**
     * The plugin with a dashboard, switched on for a project with a folder.
     *
     * @param  array<string, mixed>  $fields  in place of those of the dashboard
     */
    protected function choiceWithDashboard(array $fields = []): ProjectPluginResource
    {
        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run', 'dashboard.show'], [
            'manifestVersion' => 2,
            'dashboard' => [
                'title' => 'Words',
                'command' => ['sh', 'tools/dashboard.sh', '{input}'],
                ...$fields,
            ],
        ]);

        return $this->switchedOnFor($this->projectWithCheckout(), $release);
    }

    /**
     * Has every container a dashboard is made in end as this one from now on. A check finds one file in the project.
     */
    protected function commandEnds(ContainerResult $result): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);
        $copied = new ContainerResult(new Some(0), "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n");

        $containers->method('resultWithoutNetwork')->willReturn($copied);

        $containers->method('resultOfBuild')->willReturnCallback(
            function (string $dockerfile, ContainerStart $start) use ($result): ContainerResult {
                $this->started[] = $start;

                return $result;
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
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
                    'blocks' => [['type' => 'text', 'text' => 'All is well.']],
                ],
            ],
        ])));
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
