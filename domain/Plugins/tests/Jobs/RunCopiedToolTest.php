<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Closure;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Jobs\RunCopiedTool;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunCopiedTool::class)]
final class RunCopiedToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string PROCESS = '01j0000000000000000000pr0c';

    private Actor $agent;

    /**
     * The containers that were started.
     *
     * @var list<ContainerStart>
     */
    private array $started = [];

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

        $release = $this->approvedImport($owner, '2.0.0', ['project.read', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => [[
                'id' => 'look',
                'title' => 'Look',
                'description' => 'Looks at the copy.',
                'input' => [
                    'type' => 'object',
                    'properties' => [],
                ],
                'runs' => 'now',
                'command' => ['sh', 'tools/look.sh', '{copy}'],
            ]],
        ]);

        $choice = $this->switchedOn($owner, $release, self::PROJECT);

        $this->agent = $this->agentActor();

        $toolName = self::IMPORTED_KEY.'_look';
        $call = new PendingCopy($release->pluginId, $choice->id, $toolName, [], $this->agent->actorId(), new Some('base'));

        $this->app->make(CopyRequests::class)->keep(self::PROCESS, $call);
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

    public function test_the_tool_runs_on_the_files_sent_and_the_agent_gets_what_it_printed_once(): void
    {
        $this->containersPrint("head\tabc\nresult\tcaptured\n", 'clean');

        $this->journal->dispatched([
            new RunCopiedTool(self::PROCESS),
            new RunCopiedTool(self::PROCESS),
        ], $this->assertToldOnce('clean'));

        $tools = array_values(array_filter($this->started, self::isTool(...)));

        $this->assertCount(1, $tools);
        $this->assertSame('/copy', $tools[0]->mounts[0]->target);
    }

    public function test_the_agent_is_told_when_its_copy_could_not_be_read(): void
    {
        $this->containersPrint("result\tunknown-base\n", 'clean');

        $this->journal->dispatched(
            [new RunCopiedTool(self::PROCESS)],
            $this->assertToldOnce(__('plugins.prompts.copy.unreadable')),
        );

        $this->assertSame([], array_filter($this->started, self::isTool(...)));
    }

    /**
     * Fakes the containers: the one that unpacks prints the report, the tool its answer.
     */
    private function containersPrint(string $report, string $answer): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            function (ShortLivedContainer $container) use ($report, $answer): ContainerResult {
                $this->started[] = $container->start;

                return new ContainerResult(new Some(0), self::isTool($container->start) ? $answer : $report);
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);
    }

    /**
     * Whether the container runs the tool.
     */
    private static function isTool(ContainerStart $start): bool
    {
        return ($start->command[0] ?? '') === 'sh';
    }

    /**
     * Asserts that the agent was told this, once.
     *
     * @param  string  $text
     * @return Closure(AgentAssertableJournal): void
     */
    private function assertToldOnce(string $text): Closure
    {
        return function (AgentAssertableJournal $journal) use ($text): void {
            $journal->assertAgentWasTold($this->agent);

            $journal->assertRaised(
                AgentNoticeHeld::class,
                static fn (AgentNoticeHeld $notice): bool => $notice->text === $text,
            );
        };
    }
}
