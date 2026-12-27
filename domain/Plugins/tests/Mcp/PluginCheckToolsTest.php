<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Mcp\Tools\IndexPluginsTool;
use Domain\Plugins\Mcp\Tools\ReadPluginCheckTool;
use Domain\Plugins\Mcp\Tools\StartPluginCheckTool;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\CodeCommandmentsChecker;
use Domain\Plugins\Tests\Support\StagesPluginReleases;
use Domain\Projects\CheckoutSources;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\Tests;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[Tests(IndexPluginsTool::class)]
#[Tests(ReadPluginCheckTool::class)]
#[ToolTest(StartPluginCheckTool::class)]
final class PluginCheckToolsTest extends EngineTestCase
{
    use SeedsAccounts;
    use StagesPluginReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    public function test_an_owner_finds_the_plugin_starts_a_check_and_reads_its_outcome(): void
    {
        $pluginId = $this->switchedOnPlugin();

        JournalServer::tool(IndexPluginsTool::class, [])->assertSee('code-commandments');

        JournalServer::tool(StartPluginCheckTool::class, [
            'plugin' => $pluginId,
            'project' => self::PROJECT,
        ])->assertHasNoErrors();

        $run = Plugin::query()->findOrFail($pluginId)->checkRuns()->forChecks()->firstOrFail();

        JournalServer::tool(ReadPluginCheckTool::class, [
            'plugin' => $pluginId,
            'run' => $run->id,
        ])
            ->assertHasNoErrors()
            ->assertSee('checker-failed');

        JournalServer::tool(ReadPluginCheckTool::class, [
            'plugin' => $pluginId,
            'run' => 'missing',
        ])
            ->assertHasErrors();
    }

    public function test_an_agent_can_neither_start_nor_read_a_check(): void
    {
        $pluginId = $this->switchedOnPlugin();

        JournalServer::tool(StartPluginCheckTool::class, [
            'plugin' => $pluginId,
            'project' => self::PROJECT,
        ])
            ->assertHasNoErrors();

        $run = Plugin::query()->findOrFail($pluginId)->checkRuns()->forChecks()->firstOrFail();

        $this->asActor($this->agentActor(), static function () use ($pluginId, $run): void {
            JournalServer::tool(StartPluginCheckTool::class, [
                'plugin' => $pluginId,
                'project' => self::PROJECT,
            ])
                ->assertHasErrors();

            JournalServer::tool(ReadPluginCheckTool::class, [
                'plugin' => $pluginId,
                'run' => $run->id,
            ])
                ->assertHasErrors();
        });
    }

    /**
     * The shipped plugin switched on by an owner for the project, its snapshot captured.
     */
    private function switchedOnPlugin(): string
    {
        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturnCallback($this->foundAs(...));
        $projects->method('exists')->willReturn(true);
        $projects->method('findFirst')->willReturn(new None());

        $this->app->instance(ProjectsApi::class, $projects);

        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static fn (ShortLivedContainer $container): ContainerResult => match ($container->start->image) {
                CodeCommandmentsChecker::IMAGE => new ContainerResult(new Some(1), ''),
                default => new ContainerResult(new Some(0), "head\tabc\nfile\tf00\t3\ta.php\nresult\tcaptured\n"),
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $release = $this->stageShipped();

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->dispatch(new SwitchPluginOnCommand(
            $release->pluginId,
            $release->id,
            self::PROJECT,
            0,
            new Some('01JCHECKOUTAAAAAAAAAAAAAAA'),
        ));

        return $release->pluginId;
    }

    /**
     * What a find gives: the project, or where the files of its checkout are when that is asked.
     *
     * @param  ProjectFilters  $filters
     * @param  ResultFormat  $format
     * @return Collection<int, mixed>
     */
    private function foundAs(ProjectFilters $filters, ResultFormat $format = new ById()): Collection
    {
        if ($format instanceof CheckoutSources) {
            return new Collection([MountSource::of('journal-project-checkout')]);
        }

        return new Collection([$this->createStub(ProjectContract::class)]);
    }
}
