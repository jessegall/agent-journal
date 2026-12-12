<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Events\AgentWaitCreated;
use Domain\Core\Agents\Mcp\Tools\CreateAgentWaitTool;

#[Tests(CreateAgentWaitTool::class)]
final class CreateAgentWaitToolTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'npm test';

    public function test_the_acting_agent_waits_for_its_running_command(): void
    {
        $actorId = $this->actor()->getKey();
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => self::COMMAND])];
        $this->dispatch(new CreateShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->dispatch(new UpdateShellSegmentCommand(self::SEGMENT, UpdateShellSegmentData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        $this->recordEvents();

        JournalServer::tool(CreateAgentWaitTool::class, [
            'command' => self::COMMAND,
            'title' => 'tests',
        ])->assertHasNoErrors();

        $this->assertRaised(AgentWaitCreated::class, fn (AgentWaitCreated $created): bool => $created->actorId === $actorId);
    }
}
