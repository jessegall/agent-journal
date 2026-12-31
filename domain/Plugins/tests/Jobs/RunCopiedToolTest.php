<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Events\CopiedToolRan;
use Domain\Plugins\Jobs\RunCopiedTool;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Support\Facades\Event;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunCopiedTool::class)]
final class RunCopiedToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string PROCESS = '01j0000000000000000000pr0c';

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_the_tool_runs_on_the_files_sent_and_the_agent_gets_what_it_printed_once(): void
    {
        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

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
        $agent = $this->agentActor();
        $started = [];
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('run')->willReturnCallback(
            static function (ShortLivedContainer $container) use (&$started): ContainerResult {
                $started[] = $container->start;

                $isTool = $container->start->command !== [] && $container->start->command[0] === 'sh';

                return new ContainerResult(new Some(0), $isTool ? 'clean' : "head\tabc\nresult\tcaptured\n");
            },
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        Event::fake([CopiedToolRan::class]);

        $call = new PendingCopy($release->pluginId, $choice->id, self::IMPORTED_KEY.'_look', [], $agent->actorId(), new Some('base'));

        $this->app->make(CopyRequests::class)->keep(self::PROCESS, $call);

        $this->app->call([new RunCopiedTool(self::PROCESS), 'handle']);
        $this->app->call([new RunCopiedTool(self::PROCESS), 'handle']);

        Event::assertDispatchedTimes(CopiedToolRan::class, 1);

        Event::assertDispatched(
            CopiedToolRan::class,
            static fn (CopiedToolRan $ran): bool => $ran->callerActorId === $agent->actorId() && $ran->text === 'clean',
        );

        $tools = array_values(array_filter($started, static fn ($start): bool => ($start->command[0] ?? '') === 'sh'));

        $this->assertSame('/copy', $tools[0]->mounts[0]->target);
    }
}
