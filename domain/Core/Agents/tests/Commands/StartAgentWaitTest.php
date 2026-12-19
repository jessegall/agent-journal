<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Bus\Exceptions\ActorTypeRefused;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;

#[CommandTest(StartAgentWaitCommand::class)]
final class StartAgentWaitTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The segment.
     */
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    /**
     * The command.
     */
    private const string COMMAND = 'npm test';

    /**
     * The title.
     */
    private const string TITLE = 'the test suite';

    public function test_an_agent_waits_for_a_running_command_it_started(): void
    {
        $actorId = $this->runningCommandOf();

        $this->recordEvents();

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => ' npm test ',
            'title' => self::TITLE,
        ]))));

        $this->assertRaised(AgentWaitStarted::class, fn (AgentWaitStarted $created): bool => $created->actorId === $actorId
            && $created->segmentId === self::SEGMENT
            && $created->command === self::COMMAND
            && $created->title === self::TITLE);
    }

    public function test_a_user_cannot_start_a_wait(): void
    {
        $this->actor();

        $data = StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]);

        $this->assertThrows(fn () => $this->dispatch(new StartAgentWaitCommand($data)), ActorTypeRefused::class);
    }

    public function test_a_command_named_without_its_redirections_is_found(): void
    {
        $actorId = $this->runningCommandOf('npm test > /tmp/test.log');

        $this->recordEvents();

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));

        $this->assertRaised(AgentWaitStarted::class, fn (AgentWaitStarted $created): bool => $created->segmentId === self::SEGMENT);
    }

    public function test_a_command_that_ended_is_refused(): void
    {
        $actorId = $this->runningCommandOf();

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => 2.0,
        ])));

        $this->expectExceptionObject(AgentRefused::commandNotRunning(self::COMMAND));

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));
    }

    public function test_a_command_that_never_started_is_refused(): void
    {
        $actorId = $this->agentOn($this->codexAccount('Skips'))->actorId;

        $segments = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => self::COMMAND,
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->expectExceptionObject(AgentRefused::commandNotRunning(self::COMMAND));

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));
    }

    public function test_a_running_command_can_be_waited_for_after_fifty_newer_ones(): void
    {
        $actorId = $this->runningCommandOf();

        foreach (range(1, 51) as $index) {
            $id = sprintf('01JSEGMENTB%015d', $index);

            $segments = [WrappedSegmentData::from([
                'id' => $id,
                'text' => "ls {$index}",
            ])];

            $this->dispatch(new RecordShellSegmentsCommand($actorId, "toolu_{$index}", 'ls', 'ls', $segments));
        }

        $this->recordEvents();

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));

        $this->assertRaised(AgentWaitStarted::class, fn (AgentWaitStarted $created): bool => $created->segmentId === self::SEGMENT);
    }

    public function test_another_agents_command_is_refused(): void
    {
        $this->runningCommandOf();

        $secondActorId = $this->agentOn($this->codexAccount('Other waits'))->actorId;

        $this->expectExceptionObject(AgentRefused::commandNotRunning(self::COMMAND));

        $this->asActor($secondActorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));
    }

    /**
     * A new actor with the command started in its shell, and gives back the actor's id.
     */
    private function runningCommandOf(string $text = self::COMMAND): string
    {
        $actorId = $this->agentOn($this->codexAccount('Waits'))->actorId;

        $segments = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => $text,
        ])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', $text, $text, $segments));

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        return $actorId;
    }
}
