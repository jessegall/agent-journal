<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Mcp\Tools\MoveMachineAgentTool;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveMachineAgentTool::class)]
final class MoveMachineAgentToolTest extends EngineTestCase
{
    use OffersMachines;
    use StartsTerminalChats;

    public function test_a_machine_agent_can_move_when_the_owner_names_the_destination(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine('Laptop 1');
        $this->onlineMachine('Laptop 2');
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->whereKey($source->terminal_chat_id)->firstOrFail();
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send('inbox:'.$chat->inbox_id, 'Move to Laptop 2');

        $this->asActor($chat->agent_actor_id, fn () => JournalServer::tool(MoveMachineAgentTool::class, [
            'machine' => 'Laptop 2',
            'message' => $message->id,
        ])->assertHasNoErrors());

        $this->assertTrue($source->refresh()->move->isDefined());
    }

    public function test_a_machine_agent_cannot_choose_to_move_without_the_owners_message(): void
    {
        $parent = $this->startedChat();
        $machine = $this->onlineMachine('Laptop 1');
        $this->onlineMachine('Laptop 2');
        $start = $this->startOnMachine($machine, $parent);
        $this->asActor($parent->actorId, fn () => $this->dispatch($start));

        $source = MachineAgent::query()->sole();
        $chat = TerminalChat::query()->whereKey($source->terminal_chat_id)->firstOrFail();
        $message = strtolower((string) Str::ulid());

        $this->asActor($chat->agent_actor_id, fn () => JournalServer::tool(MoveMachineAgentTool::class, [
            'machine' => 'Laptop 2',
            'message' => $message,
        ])->assertHasErrors());

        $this->assertTrue($source->refresh()->move->isEmpty());
    }
}
