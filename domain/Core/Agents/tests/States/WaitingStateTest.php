<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Domain\Core\Agents\Jobs\ReplyToFinishedWait;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;
use PhpOption\Some;

#[StateTest(WaitingState::class)]
final class WaitingStateTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The segment.
     */
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    /**
     * The inbox id.
     */
    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    /**
     * The command.
     */
    private const string COMMAND = 'npm test';

    /**
     * The title.
     */
    private const string TITLE = 'the test suite';

    /**
     * The notice.
     */
    private const string NOTICE = 'The command you waited for, the test suite (npm test), ended with exit code 3. Read its output and carry on.';

    public function test_a_waiting_agent_is_allowed_to_end_its_turn(): void
    {
        $actorId = $this->waitingActor();

        $reply = $this->hookOf($actorId, 'Stop');

        $this->assertSame(HookDecision::Allow, $reply->decision);
    }

    public function test_the_agent_is_woken_when_the_command_ends_after_its_turn(): void
    {
        Queue::fake();

        $actorId = $this->waitingActor();

        $this->hookOf($actorId, 'Stop');

        $this->stopCommand();

        Queue::assertPushed(ReplyToFinishedWait::class, fn (ReplyToFinishedWait $job): bool => $job->actorId === $actorId
            && $job->inboxId === self::INBOX_ID
            && $job->notice === self::NOTICE);
    }

    public function test_a_working_agent_reads_that_the_command_ended_at_its_next_tool(): void
    {
        $actorId = $this->waitingActor();

        $this->stopCommand();

        $reply = $this->hookOf($actorId, 'PostToolUse');

        $this->assertStringContainsString(self::NOTICE, $reply->context);
    }

    public function test_an_agent_whose_command_ended_keeps_working_to_read_it(): void
    {
        $actorId = $this->waitingActor();

        $this->stopCommand();

        $reply = $this->hookOf($actorId, 'Stop');

        $this->assertSame(HookDecision::Deny, $reply->decision);
        $this->assertSame(self::NOTICE, $reply->reason->get());
    }

    public function test_a_new_turn_ends_the_wait(): void
    {
        $actorId = $this->waitingActor();
        $agents = $this->domain(AgentsApi::class);

        $this->assertSame(self::TITLE, $agents->waitOf($actorId)->get());

        $this->recordEvents();

        $this->hookOf($actorId, 'SessionStart');

        $this->assertRaised(AgentWaitEnded::class);
        $this->assertTrue($agents->waitOf($actorId)->isEmpty());
    }

    /**
     * A new actor waiting for npm test, which it started in its shell while it worked in an inbox; gives back the actor's
     * id.
     */
    private function waitingActor(): string
    {
        $actorId = $this->agentOn($this->codexAccount('Waits'))->actorId;
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => self::COMMAND])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]), Some::create(self::INBOX_ID))));

        return $actorId;
    }

    /**
     * Ends npm test with exit code 3.
     */
    private function stopCommand(): void
    {
        $data = RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => 2.0,
            'exitCode' => 3,
        ]);

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, $data));
    }

    /**
     * The answer to a hook moment of the actor's program that names no tool.
     */
    private function hookOf(string $actorId, string $event): HookResponse
    {
        $call = new HookCall($event, '', None::create(), [], ToolType::Other, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
