<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\AwaitingState;
use App\Engine\States\KnownFrameReader;
use App\Engine\States\Models\ActorFrame;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;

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
     * The second segment, of a build the agent waits for at the same time.
     */
    private const string BUILD_SEGMENT = '01JSEGMENTBBBBBBBBBBBBBBBB';

    /**
     * The build's command.
     */
    private const string BUILD_COMMAND = 'npm run build';

    /**
     * The build's title.
     */
    private const string BUILD_TITLE = 'the build';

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

        Queue::assertPushed(ReplyToNotice::class, fn (ReplyToNotice $job): bool => $job->actorId === $actorId
            && $job->inboxId === self::INBOX_ID
            && $job->notice === self::NOTICE);
    }

    public function test_a_working_agent_reads_that_the_command_ended_at_its_next_tool(): void
    {
        $actorId = $this->waitingActor();

        $this->stopCommand();

        $reply = $this->hookOf($actorId, 'PostToolUse');

        $this->assertStringContainsString(self::NOTICE, $reply->context->getOrElse(''));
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

        $this->assertSame(self::TITLE, $this->waitOf($actorId)->get());

        $this->recordEvents();

        $this->hookOf($actorId, 'SessionStart');

        $this->assertRaised(AgentWaitEnded::class);
        $this->assertTrue($this->waitOf($actorId)->isEmpty());
    }

    public function test_a_new_turn_on_a_resumed_session_ends_the_wait_too(): void
    {
        $actorId = $this->waitingActor();

        $this->hookOf($actorId, 'SessionResume');

        $this->assertTrue($this->waitOf($actorId)->isEmpty());
    }

    public function test_two_waits_for_one_command_share_one_wait_and_one_end(): void
    {
        $actorId = $this->waitingActor();

        $this->sayWaitingFor($actorId, self::COMMAND, self::TITLE);

        $this->assertSame(1, $this->waitCountOf($actorId));

        $this->stopCommand();

        $this->recordEvents();

        $this->hookOf($actorId, 'PostToolUse');

        $this->assertRaisedTimes(AgentWaitEnded::class, 1);
    }

    public function test_an_older_wait_that_ends_leaves_the_newer_one_waiting(): void
    {
        $actorId = $this->waitingActor();

        $this->runCommand($actorId, self::BUILD_SEGMENT, self::BUILD_COMMAND, 'toolu_2');
        $this->sayWaitingFor($actorId, self::BUILD_COMMAND, self::BUILD_TITLE);

        $this->assertSame(2, $this->waitCountOf($actorId));

        $this->stopCommand();

        $reply = $this->hookOf($actorId, 'PostToolUse');

        $this->assertStringContainsString(self::NOTICE, $reply->context->getOrElse(''));
        $this->assertSame(1, $this->waitCountOf($actorId));
        $this->assertSame(self::BUILD_TITLE, $this->waitOf($actorId)->get());
    }

    /**
     * What the actor waits for now.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    private function waitOf(string $actorId): Option
    {
        $actor = $this->app->make(ActorResolver::class)->actorOf($actorId);

        return $this->app->make(KnownFrameReader::class)
            ->findState($actor, AwaitingState::class)
            ->map(static fn (AwaitingState $wait): string => $wait->title);
    }

    /**
     * A new actor waiting for npm test, which it started in its shell while it worked in an inbox; gives back the actor's
     * id.
     */
    private function waitingActor(): string
    {
        $actorId = $this->agentOn($this->codexAccount('Waits'))->actorId;

        $this->runCommand($actorId, self::SEGMENT, self::COMMAND, 'toolu_1');

        $this->sayWaitingFor($actorId, self::COMMAND, self::TITLE);

        return $actorId;
    }

    /**
     * Starts the command in the actor's shell as one segment.
     */
    private function runCommand(string $actorId, string $segment, string $command, string $toolId): void
    {
        $segments = [WrappedSegmentData::from([
            'id' => $segment,
            'text' => $command,
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, $toolId, $command, $command, $segments));

        $this->dispatch(new RecordShellSegmentSignalCommand($segment, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));
    }

    /**
     * The actor says it waits for the command, while it works in the inbox.
     */
    private function sayWaitingFor(string $actorId, string $command, string $title): void
    {
        $data = StartAgentWaitData::from([
            'command' => $command,
            'title' => $title,
        ]);

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand($data, Some::create(self::INBOX_ID))));
    }

    /**
     * How many waits the actor's stack holds.
     */
    private function waitCountOf(string $actorId): int
    {
        return ActorFrame::query()->forActor($actorId)->forTypes(['agents.waiting'])->count();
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
        $call = new HookCall($event, [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
