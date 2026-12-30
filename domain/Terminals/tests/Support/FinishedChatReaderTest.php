<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\FinishedChatReader;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishedChatReader::class)]
final class FinishedChatReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;

    #[WritesRecords('a terminal that is open again, which only its program on a machine says')]
    public function test_the_chat_of_a_child_is_done_once_it_was_cleaned_up_with_its_copy(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent, ['read', 'write']);

        $chat = TerminalChat::query()->whereKeyNot($parent->id)->sole();
        $branch = $chat->copy_branch->get();
        $runIds = [$chat->driver_run_id, $parent->driver_run_id];
        $reader = $this->app->make(FinishedChatReader::class);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->travel(6)->minutes();
        $this->assertSame([], $reader->doneAmong($runIds, []));

        $this->dismissAgentOf($chat);

        $this->assertSame([], $reader->doneAmong($runIds, [$branch]));
        $this->assertSame([$chat->driver_run_id], $reader->doneAmong($runIds, []));

        $this->dispatch(new UpdateAgentCommand($this->agentIdOf($chat), UpdateAgentData::new(isKept: true)));
        $this->assertSame([], $reader->doneAmong($runIds, []));

        $this->dispatch(new UpdateAgentCommand($this->agentIdOf($chat), UpdateAgentData::new(isKept: false)));

        TerminalChat::query()->whereKey($chat->id)->update(['is_connected' => true]);

        $this->assertSame([], $reader->doneAmong($runIds, []));
    }

    public function test_the_chat_of_an_agent_a_user_talks_with_is_done_only_once_the_user_deletes_it(): void
    {
        $chat = $this->startedParent();
        $runIds = [$chat->driver_run_id];
        $reader = $this->app->make(FinishedChatReader::class);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->travel(90)->days();
        $this->assertSame([], $reader->doneAmong($runIds, []));

        $this->dispatch(new DeleteInboxCommand($chat->inbox_id));
        $this->travel(6)->minutes();
        $this->assertSame($runIds, $reader->doneAmong($runIds, []));
    }

    public function test_a_machine_with_more_folders_than_one_query_may_give_back_has_them_looked_up_in_parts(): void
    {
        $chat = $this->startedParent();
        $reader = $this->app->make(FinishedChatReader::class);
        $names = array_map(static fn (int $number): string => "folder-{$number}", range(1, QueryLimit::RECORD_LIMIT));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new DeleteInboxCommand($chat->inbox_id));

        $this->travel(6)->minutes();

        $done = [];

        $queries = $this->queriesOn('driver_runs', function () use ($reader, $names, $chat, &$done): void {
            $done = $reader->doneAmong([...$names, $chat->driver_run_id], []);
        });

        $this->assertSame([$chat->driver_run_id], $done);
        $this->assertGreaterThan(2, count($queries));
    }
}
