<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Support\WaitingRequests;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Mcp\PluginToolExtension;
use Domain\Plugins\Support\PluginDataVolume;
use Domain\Plugins\Support\PluginMemoryVolume;
use Domain\Plugins\Support\PluginToolRunner;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PluginToolExtension::class)]
final class PluginToolExtensionTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string SECOND_PROJECT = '01JPR0JECTBBBBBBBBBBBBBBBB';

    private const array INPUT = [
        'type' => 'object',
        'properties' => ['text' => ['type' => 'string']],
    ];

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
            'input' => [
                'type' => 'object',
                'properties' => [
                    'reach' => [
                        'type' => 'string',
                        'enum' => ['changes', 'project'],
                        'default' => 'changes',
                    ],
                ],
            ],
            'runs' => 'process',
            'command' => ['lines', 'scan', '{project}'],
        ],
        [
            'id' => 'look',
            'title' => 'Look',
            'description' => 'Looks at the copy.',
            'input' => [
                'type' => 'object',
                'properties' => [
                    'rule' => ['type' => 'string'],
                    'keys' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                    ],
                ],
            ],
            'runs' => 'now',
            'command' => [
                'sh',
                'tools/look.sh',
                '{copy}',
                '{data}',
                '{report}',
                '--agent={agent}',
                '--at-work={agents}',
                '--project={projectId}',
                '--rule={input.rule}',
                '{input.keys}',
            ],
        ],
        [
            'id' => 'draft',
            'title' => 'Draft',
            'description' => 'Reads a piece of the copy and writes about it.',
            'input' => self::INPUT,
            'runs' => 'now',
            'command' => ['sh', 'tools/draft.sh', '{copy}'],
        ],
    ];

    private const string SCANNER = 'ghcr.io/acme/line-counter@sha256:'
        .'0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    private Actor $agent;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $this->app->bind(DockerService::class, static fn (): SeenDocker => new SeenDocker());

        $permissions = ['project.read', 'checks.run', 'checks.run-image', 'tools.run'];

        $release = $this->approvedImport($owner, '2.0.0', $permissions, [
            'manifestVersion' => 2,
            'checker' => [
                'image' => self::SCANNER,
                'command' => ['lines', 'scan', '{project}'],
            ],
            'tools' => self::TOOLS,
        ]);

        $this->switchedOn($owner, $release, self::PROJECT);

        $this->agent = $this->agentActor();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_an_agent_has_the_tools_of_the_plugins_that_are_on_in_its_project(): void
    {
        $tools = $this->toolsIn(self::PROJECT);

        $names = [
            self::IMPORTED_KEY.'_count',
            self::IMPORTED_KEY.'_check',
            self::IMPORTED_KEY.'_look',
            self::IMPORTED_KEY.'_draft',
        ];

        $this->assertSame($names, array_keys($tools));
        $this->assertSame(self::INPUT, $tools[self::IMPORTED_KEY.'_count']->toArray()['inputSchema']);
        $this->assertSame([], $this->toolsIn(self::SECOND_PROJECT));
    }

    public function test_a_tool_gives_what_its_command_prints_from_a_container_without_network(): void
    {
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$started): ContainerResult {
                $started[] = $container->start;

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

    public function test_a_tool_is_told_who_calls_and_sees_the_copy_and_the_folder_of_the_plugin(): void
    {
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$started): ContainerResult {
                $started[] = $container->start;

                return new ContainerResult(new Some(3), 'done');
            },
        );

        $copy = new WorkingFolder('/projects/current', [Mount::at('copy', '/projects/current', false)]);
        $folders = $this->createStub(WorkingFolderReader::class);

        $folders->method('readableFolderOf')->willReturn(new Some($copy));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $this->app->instance(WorkingFolderReader::class, $folders);

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_look'];

        $this->dispatchRun();
        $this->workTogetherIn(self::PROJECT);

        $this->assertSame('done', (string) $this->responseOf($tool, ['keys' => ['first', 'second']])->content());

        // Before the tool, its volumes are made its user's.
        $start = array_last($started);

        $this->assertSame($this->agent->actorId(), $start->environment->valueOf('JOURNAL_AGENT')->get());
        $this->assertSame(self::PROJECT, $start->environment->valueOf('JOURNAL_PROJECT')->get());
        $this->assertSame($this->agent->actorId(), $start->environment->valueOf('JOURNAL_AGENTS_AT_WORK')->get());

        $agent = $this->agent->actorId();

        $this->assertSame([
            'sh', 'tools/look.sh', '/copy', '/data', '/data/report.json', "--agent={$agent}", "--at-work={$agent}",
            '--project='.strtolower(self::PROJECT), 'first', 'second',
        ], $start->command);

        $this->assertEquals(
            [
                Mount::at('copy', '/copy', true),
                PluginDataVolume::of(self::PROJECT, self::IMPORTED_KEY)->mountAt('/data', false),
                PluginMemoryVolume::of(self::PROJECT)->mountAt('/cache', false),
            ],
            $start->mounts,
        );
    }

    public function test_a_tool_that_only_reads_the_copy_can_write_what_the_scanner_remembers(): void
    {
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$started): ContainerResult {
                $started[] = $container->start;

                return new ContainerResult(new Some(0), 'done');
            },
        );

        $copy = new WorkingFolder('/projects/current', [Mount::at('copy', '/projects/current', false)]);
        $folders = $this->createStub(WorkingFolderReader::class);

        $folders->method('readableFolderOf')->willReturn(new Some($copy));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
        $this->app->instance(WorkingFolderReader::class, $folders);

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_draft'];

        $this->dispatchRun();

        $this->assertSame('done', (string) $this->responseOf($tool, ['text' => 'a word'])->content());

        $start = array_last($started);

        $this->assertSame('/cache', $start->environment->valueOf('XDG_CACHE_HOME')->get());
        $this->assertEquals(
            [Mount::at('copy', '/copy', true), PluginMemoryVolume::of(self::PROJECT)->mountAt('/cache', false)],
            $start->mounts,
        );
    }

    public function test_a_tool_that_reads_the_copy_is_refused_to_an_agent_without_one_on_the_server(): void
    {
        $runs = 0;
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(static function () use (&$runs): never {
            $runs++;

            throw new RuntimeException('No container is to run.');
        });

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_look'];
        $given = $this->responseOf($tool, []);

        $this->assertTrue($given->isError());
        $this->assertSame(__('plugins.refused.copy_elsewhere'), (string) $given->content());
        $this->assertSame(0, $runs);
    }

    public function test_a_tool_that_reads_the_copy_of_a_users_machine_says_that_a_scan_is_needed_first(): void
    {
        $folders = $this->createStub(WorkingFolderReader::class);

        $folders->method('readableFolderOf')->willReturn(new None());

        $this->app->instance(WorkingFolderReader::class, $folders);

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_look'];

        $this->dispatchRun(new Some('/home/someone/project'));

        $given = $this->responseOf($tool, []);

        $this->assertTrue($given->isError());
        $this->assertSame(__('plugins.refused.nothing_checked'), (string) $given->content());
    }

    public function test_the_tools_of_a_plugin_with_its_own_scanner_run_in_its_image(): void
    {
        $image = 'ghcr.io/someone/checker@sha256:'.str_repeat('a', 64);
        $permissions = ['project.read', 'checks.run', 'checks.run-image', 'tools.run'];
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$started): ContainerResult {
                $started[] = $container;

                return new ContainerResult(new Some(0), 'done');
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $owner = $this->journalOwner();

        $release = $this->approvedImport($owner, '3.0.0', $permissions, [
            'manifestVersion' => 2,
            'checker' => [
                'image' => $image,
                'command' => ['scan', '{project}'],
            ],
            'tools' => [self::TOOLS[0]],
        ]);

        $this->switchedOn($owner, $release, self::SECOND_PROJECT);

        $tool = $this->toolsIn(self::SECOND_PROJECT)[self::IMPORTED_KEY.'_count'];

        $this->app->instance(DockerService::class, new SeenDocker());

        $this->assertSame('done', (string) $this->responseOf($tool, ['text' => 'two'])->content());
        $this->assertSame($image, $started[0]->start->image);
        $this->assertSame('sh', $started[0]->start->entrypoint->get()[0]);
        $this->assertTrue($started[0]->dockerfile->isEmpty());
    }

    public function test_a_tool_while_others_wait_starts_no_container_and_says_to_try_again(): void
    {
        $containers = $this->createMock(ShortLivedContainerRunner::class);

        $containers->expects($this->never())->method('run');

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $waiting = $this->app->make(WaitingRequests::class);
        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_count'];
        $call = fn (): Response => $this->responseOf($tool, ['text' => 'two words']);
        $given = $waiting->run(static fn (): Option => $waiting->run($call))->get()->get();

        $this->assertTrue($given->isError());
        $this->assertSame(__('plugins.mcp.declared_tool.busy'), (string) $given->content());
    }

    /**
     * @param  array<string, string>  $input
     * @param  RunReach  $reach
     */
    #[TestWith([[], RunReach::Changes])]
    #[TestWith([['reach' => 'project'], RunReach::Project])]
    public function test_a_check_reads_what_the_agent_names_or_else_the_default_of_the_plugin(
        array $input,
        RunReach $reach,
    ): void {
        Queue::fake();

        $tool = $this->toolsIn(self::PROJECT)[self::IMPORTED_KEY.'_check'];

        $this->assertFalse($this->responseOf($tool, $input)->isError());
        $this->assertDatabaseHas('plugin_check_runs', ['reach' => $reach->value]);
    }

    public function test_only_the_list_of_tools_reads_the_plugins_and_no_call_of_the_journals_own_tools(): void
    {
        $this->workInProject(self::PROJECT);

        $this->dispatchRun();

        $ask = fn (string $method, array $params): TestResponse => $this->withToken('token')->postJson('/agent/mcp/v1', [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => $method,
            'params' => $params,
        ])->assertOk();

        $listed = $this->queriesOn('project_plugins', static fn (): TestResponse => $ask('tools/list', []));

        $called = $this->queriesOn('project_plugins', static fn (): TestResponse => $ask('tools/call', [
            'name' => 'overview_read',
            'arguments' => [],
        ]));

        $this->assertNotSame([], $listed);
        $this->assertSame([], $called);
    }

    /**
     * Has the agent work in the project, also when all agents are asked about at once.
     */
    private function workTogetherIn(string $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn(new Some($projectId));
        $working->method('projectsOf')->willReturn([$this->agent->actorId() => $projectId]);

        $this->app->instance(WorkingProjectReader::class, $working);
    }

    /**
     * Starts a run of the agent, which makes it one at work.
     *
     * @param  Option<string>  $folder
     */
    private function dispatchRun(Option $folder = new None()): void
    {
        $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            'inbox:chat',
            DriverRun::hashOf('token'),
            driver: StreamJsonDriver::class,
            workingFolder: $folder,
        ));
    }

    /**
     * The tools the agent has while it works in the project, by their name.
     *
     * @param  string  $projectId
     * @return array<string, Tool>
     */
    private function toolsIn(string $projectId): array
    {
        // The reader the test plays is shared within a request too, so it comes after what is forgotten.
        $this->app->forgetScopedInstances();

        $this->workInProject($projectId);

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
}
