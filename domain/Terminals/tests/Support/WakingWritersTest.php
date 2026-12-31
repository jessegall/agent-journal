<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Dto\ActorOrigin;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RecordTerminalMachine\RecordTerminalMachineCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\WakingWriters;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Engine\Fixtures\KnownOrigins;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(WakingWriters::class)]
final class WakingWritersTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use DispatchesLocalAgents;
    use SeedsInbox;
    use SeedsOutsiders;

    public function test_somebody_outside_this_journal_never_starts_a_closed_terminal(): void
    {
        $chat = $this->closedChat();
        $outsider = $this->outsider();
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $inboxId = $this->sharedInbox($outsider, $agent, $this->actor())->id;

        $this->write($outsider, $inboxId);
        $this->write($this->actor(), $inboxId);

        $writers = $this->domain(WakingWriters::class);

        $this->assertFalse($writers->mayWake($chat, $inboxId, [$outsider->actorId()]));
        $this->assertTrue($writers->mayWake($chat, $inboxId, [$this->actor()->actorId()]));
        $this->assertTrue($writers->mayWake($chat, $inboxId, []));
    }

    public function test_held_news_starts_a_closed_terminal_by_its_writer(): void
    {
        $chat = $this->closedChat();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));

        $this->holdNewsOf($chat, 'comment:1', $this->outsider()->actorId());

        $this->assertTrue(TerminalChat::query()->findOrFail($chat->id)->start_wanted_since->isEmpty());

        $this->holdNewsOf($chat, 'comment:2', $this->actor()->actorId());

        $this->assertTrue(TerminalChat::query()->findOrFail($chat->id)->start_wanted_since->isDefined());
    }

    public function test_stop_ends_a_waiting_start_until_its_owner_writes_again(): void
    {
        $chat = $this->closedChat();

        $this->dispatch(new RecordTerminalMachineCommand($chat->id, '0123456789abcdef0123456789abcdef'));
        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $this->dispatch(new StopAgentCommand($agent->id));

        $stopped = TerminalChat::query()->findOrFail($chat->id);
        $inboxId = $this->sharedWith($chat);

        $this->assertTrue($stopped->start_wanted_since->isEmpty());
        $this->assertFalse($this->domain(WakingWriters::class)->mayWake($stopped, $inboxId, []));

        $this->travel(1)->seconds();
        $this->write($this->actor(), $inboxId);

        $this->assertTrue($this->domain(WakingWriters::class)->mayWake($stopped, $inboxId, []));
    }

    #[WritesRecords('more repeated messages than a test has time to send one by one')]
    public function test_repeated_outsider_writes_are_read_as_distinct_writers(): void
    {
        $chat = $this->closedChat();
        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $this->dispatch(new StopAgentCommand($agent->id));
        $chat = $chat->fresh();
        $outsider = $this->outsider();
        $terminalActor = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $inboxId = $this->sharedInbox($outsider, $terminalActor, $this->actor())->id;
        $this->travel(1)->seconds();
        $this->write($outsider, $inboxId);
        $message = (array) DB::table('messages')->where('inbox_id', $inboxId)->first();
        $rows = [];

        foreach (range(1, 501) as $number) {
            $rows[] = [...$message, 'id' => strtolower((string) Str::ulid()), 'number' => $message['number'] + $number];
        }

        DB::table('messages')->insert($rows);
        $reader = $this->domain(WakingWriters::class);
        $allowed = true;
        $queries = $this->queriesOn('messages', function () use ($reader, $chat, $inboxId, &$allowed): void {
            $allowed = $reader->mayWake($chat, $inboxId, []);
        });

        $this->assertFalse($allowed);
        $this->assertLessThanOrEqual(1, count($queries));
    }

    #[WritesRecords('more distinct outside writers than a test has time to create one by one')]
    public function test_a_later_owner_is_found_after_a_page_of_outside_writers(): void
    {
        $chat = $this->closedChat();
        $agent = $this->domain(AgentsApi::class)->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $this->dispatch(new StopAgentCommand($agent->id));
        $chat = $chat->fresh();
        $outsider = $this->outsider();
        $terminalActor = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);
        $inboxId = $this->sharedInbox($outsider, $terminalActor, $this->actor())->id;
        $this->travel(1)->seconds();
        $this->write($outsider, $inboxId);
        $message = (array) DB::table('messages')->where('inbox_id', $inboxId)->first();
        $rows = [];

        foreach (range(1, 101) as $number) {
            $actorId = sprintf('%026d', $number);
            KnownOrigins::$origins[$actorId] = new ActorOrigin('Other journal', false);
            $rows[] = [
                ...$message,
                'id' => strtolower((string) Str::ulid()),
                'actor_id' => $actorId,
                'number' => $message['number'] + $number,
            ];
        }

        DB::table('messages')->insert($rows);
        $this->write($this->actor(), $inboxId);
        $reader = $this->domain(WakingWriters::class);
        $allowed = false;
        $queries = $this->queriesOn('messages', function () use ($reader, $chat, $inboxId, &$allowed): void {
            $allowed = $reader->mayWake($chat, $inboxId, []);
        });

        $this->assertTrue($allowed);
        $this->assertCount(2, $queries);
    }

    private function holdNewsOf(TerminalChat $chat, string $source, string $writerId): void
    {
        $data = HoldAgentNoticeData::new($source, 'News.', writerId: $writerId);

        $this->dispatch(new StartWithNoticeCommand($chat->agent_actor_id, $data));
    }

    private function closedChat(): TerminalChat
    {
        $chat = $this->startedParent();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        return $chat->fresh();
    }

    private function sharedWith(TerminalChat $chat): string
    {
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);

        return $this->openInbox('Lamps', [$agent, $this->actor()])->id;
    }

    private function write(Actor $writer, string $inboxId): void
    {
        $this->asActor($writer, fn (): mixed => $this->domain(InboxesApi::class)->send($inboxId, 'Please go on'));
    }
}
