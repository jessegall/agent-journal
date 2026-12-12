<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\Commands\CreateAgentWait\CreateAgentWaitCommand;
use Domain\Core\Agents\Data\CreateAgentWaitData;
use Domain\Core\Agents\Events\AgentWaitCreated;
use Domain\Core\Agents\Exceptions\AgentRefused;

#[Tests(CreateAgentWaitCommand::class)]
final class CreateAgentWaitTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'npm test';

    private const string TITLE = 'the test suite';

    public function test_an_agent_waits_for_a_running_command_it_started(): void
    {
        $actorId = $this->runningCommandOf();
        $this->recordEvents();

        $this->asActor($actorId, fn () => $this->dispatch(new CreateAgentWaitCommand(CreateAgentWaitData::from([
            'command' => ' npm test ',
            'title' => self::TITLE,
        ]))));

        $this->assertRaised(AgentWaitCreated::class, fn (AgentWaitCreated $created): bool => $created->actorId === $actorId
            && $created->segmentId === self::SEGMENT
            && $created->command === self::COMMAND
            && $created->title === self::TITLE);
    }

    public function test_a_command_named_without_its_redirections_is_found(): void
    {
        $actorId = $this->runningCommandOf('npm test > /tmp/test.log');
        $this->recordEvents();

        $this->asActor($actorId, fn () => $this->dispatch(new CreateAgentWaitCommand(CreateAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));

        $this->assertRaised(AgentWaitCreated::class, fn (AgentWaitCreated $created): bool => $created->segmentId === self::SEGMENT);
    }

    public function test_a_command_that_ended_is_refused(): void
    {
        $actorId = $this->runningCommandOf();

        $this->dispatch(new UpdateShellSegmentCommand(self::SEGMENT, UpdateShellSegmentData::from([
            'signal' => ShellSegmentSignal::Stopped,
            'at' => 2.0,
        ])));

        $this->expectExceptionObject(AgentRefused::commandNotRunning(self::COMMAND));

        $this->asActor($actorId, fn () => $this->dispatch(new CreateAgentWaitCommand(CreateAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));
    }

    public function test_another_agents_command_is_refused(): void
    {
        $this->runningCommandOf();
        $secondActorId = $this->domain(ActorsStore::class)->create()->id;

        $this->expectExceptionObject(AgentRefused::commandNotRunning(self::COMMAND));

        $this->asActor($secondActorId, fn () => $this->dispatch(new CreateAgentWaitCommand(CreateAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));
    }

    /**
     * A new actor with the command started in its shell, and gives back the actor's id.
     */
    private function runningCommandOf(string $text = self::COMMAND): string
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => $text])];
        $this->dispatch(new CreateShellSegmentsCommand($actorId, 'toolu_1', $text, $text, $segments));

        $this->dispatch(new UpdateShellSegmentCommand(self::SEGMENT, UpdateShellSegmentData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        return $actorId;
    }
}
