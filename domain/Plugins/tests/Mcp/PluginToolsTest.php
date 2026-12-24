<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Mcp\Contracts\ToolIndex;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\StartToolCheck\StartToolCheckCommand;
use Domain\Plugins\Mcp\DeclaredTool;
use Domain\Plugins\Mcp\PluginToolExtension;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\PluginToolContainer;
use Domain\Plugins\Support\PluginToolRunner;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Projects\Contracts\WorkingProjectReader;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[CommandTest(StartToolCheckCommand::class)]
#[Tests(PluginToolExtension::class)]
#[Tests(DeclaredTool::class)]
#[Tests(PluginToolRunner::class)]
#[Tests(PluginToolContainer::class)]
final class PluginToolsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string OTHER_PROJECT = '01JPROJECTBBBBBBBBBBBBBBBB';

    private const array INPUT = ['type' => 'object', 'properties' => ['text' => ['type' => 'string']]];

    private const array TOOLS = [
        [
            'id' => 'count',
            'title' => 'Count words',
            'description' => 'Counts the words of a text.',
            'input' => self::INPUT,
            'runs' => 'now',
            'command' => ['sh', 'tools/count.sh', '{input}'],
        ],
        [
            'id' => 'check',
            'title' => 'Check',
            'description' => 'Checks the project.',
            'input' => ['type' => 'object'],
            'runs' => 'process',
            'command' => ['commandments', 'check', '{project}'],
        ],
    ];

    private Actor $agent;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $release = $this->approvedImport($owner, '2.0.0', ['project.read', 'checks.run', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => self::TOOLS,
        ]);

        $this->switchedOn($owner, $release, self::PROJECT);

        $this->agent = $this->agentActor();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_an_agent_has_the_tools_of_the_plugins_that_are_on_in_its_project(): void
    {
        $tools = $this->toolsIn(self::PROJECT);

        $this->assertSame([self::IMPORTED_KEY.'_count', self::IMPORTED_KEY.'_check'], array_keys($tools));
        $this->assertSame(self::INPUT, $tools[self::IMPORTED_KEY.'_count']->toArray()['inputSchema']);
        $this->assertSame([], $this->toolsIn(self::OTHER_PROJECT));
    }

    public function test_a_tool_gives_what_its_command_prints_from_a_container_without_network(): void
    {
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('resultOfBuild')->willReturnCallback(
            static function (string $dockerfile, ContainerStart $start) use (&$started): ContainerResult {
                $started[] = $start;

                return new ContainerResult(new Some(count($started) - 1), 'two words');
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_count'];
        $given = $this->responseOf($tool, ['text' => 'two words']);

        $this->assertFalse($given->isError());
        $this->assertStringContainsString('two words', (string) $given->content());
        $this->assertSame(['sh', 'tools/count.sh', '/tmp/input.json'], $started[0]->command);
        $this->assertTrue($this->responseOf($tool, [])->isError());
    }

    public function test_an_agent_starts_the_check_of_its_own_project_alone(): void
    {
        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_check'];

        $this->assertFalse($this->responseOf($tool, [])->isError());

        $run = PluginCheckRun::query()->firstOrFail();

        $this->assertSame($this->agent->actorId(), $run->actor_id);

        $this->workIn(self::OTHER_PROJECT);

        $this->assertTrue($this->responseOf($tool, [])->isError());
        $this->assertSame(1, PluginCheckRun::query()->count());
    }

    /**
     * The tools the agent has while it works in the project, by their name.
     *
     * @return array<string, Tool>
     */
    private function toolsIn(string $projectId): array
    {
        $this->workIn($projectId);

        $tools = $this->asActor($this->agent, fn (): array => $this->app->make(ToolIndex::class)->added());

        return array_column(array_map(static fn (Tool $tool): array => [$tool->name(), $tool], $tools), 1, 0);
    }

    /**
     * What the tool gives the agent for the fields.
     *
     * @param  Tool  $tool
     * @param  array<string, mixed>  $fields
     * @return Response
     */
    private function responseOf(Tool $tool, array $fields): Response
    {
        $runner = $this->app->make(PluginToolRunner::class);

        return $this->asActor($this->agent, static fn (): Response => $tool->handle(new Request($fields), $runner));
    }

    /**
     * Lets every agent work in the project.
     */
    private function workIn(string $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn(new Some($projectId));
        $working->method('checkoutOf')->willReturn(new None());

        $this->app->instance(WorkingProjectReader::class, $working);
    }
}
