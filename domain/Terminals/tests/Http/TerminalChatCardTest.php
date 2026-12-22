<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use Domain\Chat\Enums\RecordCardStatus;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Http\TerminalChatCard;
use Domain\Terminals\Listeners\DockWaitingTerminal;
use Domain\Terminals\Listeners\UndockAllowedTerminal;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(TerminalChatCard::class)]
#[CoversClass(DockWaitingTerminal::class)]
#[CoversClass(UndockAllowedTerminal::class)]
final class TerminalChatCardTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_waiting_terminal_shows_in_its_chat_with_its_code_and_allow_until_it_is_allowed(): void
    {
        $chat = $this->waitingChat('ABC123');

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('dock.items.0.card.title', 'laptop · '.__('terminals.continuation.code', ['code' => 'ABC123']))
            ->where('dock.items.0.card.action.label', __('terminals.continuation.allow')));

        $allow = AllowTerminalChatContinuationData::new('ABC123');
        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allow));

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('dock.items', 0),
        );
    }

    public function test_a_second_request_shows_its_own_code(): void
    {
        $chat = $this->waitingChat('ABC123');

        $this->requestWith($chat, 'XYZ789');

        $this->get("/chats/{$chat->inbox_id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('dock.items', 1)
            ->where('dock.items.0.card.title', 'laptop · '.__('terminals.continuation.code', ['code' => 'XYZ789'])));
    }

    public function test_another_user_of_the_chat_sees_the_card_without_allow(): void
    {
        $chat = $this->waitingChat('ABC123');
        $other = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chat->inbox_id, $other->actorId()));

        $card = $this->asActor(
            $other,
            fn (): array => $this->app->make(TerminalChatCard::class)->cardsOf([$chat->id]),
        )[$chat->id];

        $this->assertTrue($card->action->isEmpty());
    }

    public function test_a_request_that_ran_out_has_no_allow(): void
    {
        $chat = $this->waitingChat('ABC123');

        $this->travel(TerminalChat::CONTINUE_MINUTES + 1)->minutes();

        $card = $this->app->make(TerminalChatCard::class)->cardsOf([$chat->id])[$chat->id];

        $this->assertTrue($card->action->isEmpty());
        $this->assertSame(RecordCardStatus::Ended, $card->status);
    }

    /**
     * The chat of a new terminal, closed, with a terminal on a laptop that waits to go on with it.
     */
    private function waitingChat(string $code): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->requestWith($chat, $code);

        return $chat->fresh();
    }

    /**
     * Requests to go on with the chat from a terminal that shows the code.
     */
    private function requestWith(TerminalChat $chat, string $code): void
    {
        $data = RequestTerminalChatContinuationData::new($code, hash('sha256', $code), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));
    }
}
