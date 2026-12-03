<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Actors\ActorReference;
use App\Inboxes\Models\Inbox;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Listeners\DockOutlastedRun;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;

/**
 * An agent's command that runs on past a quick command's wait docks in the agent's own chat with one chat mark, once,
 * however many heartbeats follow.
 */
#[TestsMachinery(DockOutlastedRun::class)]
final class DockOutlastedRunTest extends TestCase
{
    use CommitsHookRows;

    /**
     * The chat's docking and marks follow the run's commit, so the test commits and empties what it wrote.
     */
    private const array TABLES = ['dock_placements', 'chat_messages', 'process_runs'];

    public function test_a_long_command_docks_in_the_agents_chat_with_one_mark(): void
    {
        $journal = $this->journal->owner()->agent('Builder')->actAs('Builder')->processRun('Build', 'sleep 60')
            ->outlastedRun('Build')->heartbeatOfRun('Build');
        $run = $journal->processRunCalled('Build');
        $chat = Inbox::findPersonalOf(ActorReference::of($journal->agentCalled('Builder')))->id;

        $docked = DockPlacement::query()->where('inbox_id', $chat)->where('dockable_id', $run->id)->sole();
        $mark = ChatMessage::query()->where('inbox_id', $chat)->where('source_id', $run->id)->sole();

        $this->assertSame(ProcessRun::linkType(), $docked->dockable_type);
        $this->assertSame(ChatMessageType::Event, $mark->type);
    }
}
