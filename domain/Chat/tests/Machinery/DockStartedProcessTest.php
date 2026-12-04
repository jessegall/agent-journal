<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Processes\Commands\StartProcess\StartProcessCommand;
use App\Processes\Models\ProcessRun;
use App\Shell\Enums\ShellCommandGroup;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Listeners\DockStartedProcess;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * A process an agent starts with start_process docks in the agent's own chat at once and leaves one chat mark there
 * that reads the run.
 */
#[TestsMachinery(DockStartedProcess::class)]
final class DockStartedProcessTest extends TestCase
{
    use CommitsHookRows;

    /**
     * The chat's docking and marks follow the run's commit, so the test commits and empties what it wrote.
     */
    private const array TABLES = ['dock_placements', 'chat_messages', 'process_runs'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.processes.runner' => true]);
        $this->journal->owner()->agent('Builder')->holdSupervisorStarts();
        $this->journal->sessionOf('Builder')->runIn('container-1');
    }

    public function test_a_started_process_docks_in_the_agents_chat_with_one_mark(): void
    {
        $chat = $this->chatWithBuilder();
        $number = $this->journal->runAs('Builder', new StartProcessCommand('cat composer.json', 'read the composer file', ShellCommandGroup::Tool));
        $run = $this->journal->runOfOutput($number);

        $docked = DockPlacement::query()->where('inbox_id', $chat)->where('dockable_id', $run->id)->sole();
        $mark = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $run->id)->sole();

        $this->assertSame(ProcessRun::linkType(), $docked->dockable_type);
        $this->assertSame(ChatMessageType::Event, $mark->type);
    }

    private function chatWithBuilder(): string
    {
        $members = [$this->journal->actorCalled('Owner'), $this->journal->actorCalled('Builder')];

        return $this->journal->run(new StartChatCommand($members));
    }
}
