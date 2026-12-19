<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Mcp\Tools\StartAgentWaitTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[ToolTest(StartAgentWaitTool::class)]
final class StartAgentWaitToolTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'npm test';

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_the_acting_agent_waits_for_its_running_command(): void
    {
        $this->actor();

        $actorId = $this->agentOn($this->codexAccount('Waits'))->actorId;
        $actor = $this->app->make(ActorResolver::class)->actorOf($actorId);

        $this->workInRun($actor, self::INBOX_ID);

        $segments = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => self::COMMAND,
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::SEGMENT,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, 1.0),
            ),
        );

        $this->recordEvents();

        $this->asActor($actor, fn () => JournalServer::tool(StartAgentWaitTool::class, [
            'command' => self::COMMAND,
            'title' => 'tests',
        ])->assertHasNoErrors()->assertSee(__('agents.mcp.tools.start_wait.answer')));

        $this->assertRaised(AgentWaitStarted::class, fn (
            AgentWaitStarted $created,
        ): bool => $created->actorId === $actorId
            && $created->inboxId->get() === self::INBOX_ID);
    }
}
