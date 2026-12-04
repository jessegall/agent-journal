<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Processes\Models\ProcessRun;
use Domain\Chat\Commands\PlaceDockSource\PlaceDockSourceCommand;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A projected source docks in its admitted chat once, attributed to the captured recipient; placing it again answers
 * the placement it has.
 */
#[TestsCommand(PlaceDockSourceCommand::class)]
final class PlaceDockSourceTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = ['chat_messages', 'dock_placements', 'process_runs', 'agent_stacks', 'shell_receipts'];

    public function test_a_source_docks_once_and_placing_it_again_keeps_the_same_placement(): void
    {
        $this->journal->owner()->agent('Builder');
        $builder = $this->journal->actorCalled('Builder');
        $chat = $this->journal->actAs('Owner')->run(new StartChatCommand([$this->journal->actorCalled('Owner'), $builder]));
        $run = $this->journal->actAs('Builder')->createProcessRun('Build', 'sleep 1');
        $command = new PlaceDockSourceCommand($chat, DockIdentity::of($run), $builder);

        $first = $this->journal->run($command);
        $again = $this->journal->run($command);

        $placement = DockPlacement::query()->where('inbox_id', $chat)->sole();
        $this->assertSame($first, $again);
        $this->assertSame($placement->id, $first);
        $this->assertSame(ProcessRun::linkType(), $placement->dockable_type);
    }
}
