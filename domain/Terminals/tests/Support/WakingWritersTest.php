<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WakingWriters::class)]
final class WakingWritersTest extends EngineTestCase
{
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
