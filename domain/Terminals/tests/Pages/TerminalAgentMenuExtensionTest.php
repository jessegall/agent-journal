<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Pages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Http\Extensions\TerminalAgentMenuExtension;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalAgentMenuExtension::class)]
final class TerminalAgentMenuExtensionTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_message_waits_while_the_terminal_is_closed_until_the_agent_replies(): void
    {
        Bus::fake();

        $chat = $this->chatOfRun();
        $inboxes = $this->domain(InboxesApi::class);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $message = $inboxes->send($chat->inbox_id, 'Hello');

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.delivery.state', MessageDelivery::Waiting->value)
            ->where('agentBar.waitingFor', __('chat.agent_bar.until_back'))
            ->where('agentBar.restingLabel', __('agents.resting_status.offline'))
            ->where('agentBar.isOffline', true));

        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agent_actor_id);

        $this->asActor($agent, fn () => $inboxes->send($chat->inbox_id, 'Hi', new Some($message->id)));

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.delivery.state', MessageDelivery::Replied->value));
    }

    public function test_the_agents_menu_offers_to_run_without_the_terminal_once_it_is_closed(): void
    {
        $chat = $this->chatOfRun();

        $this->assertSame(__('terminals.run_without.still_open'), $this->runWithoutItem($chat)['disabledReason']);

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->assertNull($this->runWithoutItem($chat)['disabledReason']);

        $expected = __('terminals.run_without.question');
        $actual = $this->runWithoutItem($chat)['action']['page']['confirm'];

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    /**
     * A new terminal chat with its terminal open.
     */
    private function chatOfRun(): TerminalChat
    {
        $run = $this->startedChat();

        return TerminalChat::query()->forRun($run->id)->firstOrFail();
    }

    /**
     * Run without terminal as the agent's menu shows it.
     *
     * @param  TerminalChat  $chat
     * @return array<string, mixed>
     */
    private function runWithoutItem(TerminalChat $chat): array
    {
        $agent = Agent::query()->forActorIds([$chat->agent_actor_id])->firstOrFail();
        $request = MenuRequest::of(RecordMenu::KEY, "agent:{$agent->id}", $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();
        $items = array_merge(...array_column($menu->toArray()['groups'], 'items'));

        return array_find(
            $items,
            static fn (array $item): bool => $item['label'] === __('terminals.run_without.label'),
        );
    }
}
