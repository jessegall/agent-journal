<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Processes\Models\ProcessRun;
use Domain\Chat\Commands\DockActivitySource\DockActivitySourceCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A projected source docks in its admitted chat once, attributed to the captured recipient; docking it again answers
 * the entry it has.
 */
#[TestsCommand(DockActivitySourceCommand::class)]
final class DockActivitySourceTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['chat_messages', 'dock_entries', 'process_runs', 'agent_stacks', 'shell_receipts'];

    public function test_a_source_docks_once_and_placing_it_again_keeps_the_same_entry(): void
    {
        $this->journal->owner()->agent('Builder');
        $builder = $this->journal->actorCalled('Builder');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$this->journal->actorCalled('Owner'), $builder]))->get()->id;
        $run = $this->journal->actAs('Builder')->createProcessRun('Build', 'sleep 1');
        $command = new DockActivitySourceCommand($chat, DockIdentity::of($run), $builder);

        $first = $this->journal->run($command)->get();
        $again = $this->journal->run($command)->get();

        $entry = DockEntry::query()->where('chat_id', $chat)->sole();
        $this->assertEquals($first, $again);
        $this->assertSame($entry->id, $first->id);
        $this->assertSame(ProcessRun::linkType(), $entry->dockable_type);
    }
}
