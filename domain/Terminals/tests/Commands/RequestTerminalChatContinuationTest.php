<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RestartCodeStore;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RequestTerminalChatContinuationCommand::class)]
final class RequestTerminalChatContinuationTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SECRET = 'the-secret-of-the-terminal';

    public function test_an_offline_chat_waits_for_its_owner_with_the_code_and_machine(): void
    {
        $chat = $this->requestedChat();

        $this->assertSame('ABC123', $chat->continue_code->get());
        $this->assertSame('laptop', $chat->continue_machine->get());
        $this->assertFalse($chat->is_continue_allowed);
    }

    public function test_a_chat_open_in_another_terminal_cannot_be_requested_for(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $data = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', self::SECRET), 'laptop');

        $this->expectException(TerminalChatContinuationRefused::class);

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));
    }

    public function test_a_refused_continuation_leaves_its_grant_available(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $code = $this->app->make(RestartCodeStore::class)->give($chat->id);
        $issued = RequestTerminalChatContinuationCommand::issue($chat->id, 'laptop', new Some($code));

        $this->assertThrows(
            fn () => $this->dispatch($issued->command),
            TerminalChatContinuationRefused::class,
        );

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch($issued->command);

        $this->assertTrue($chat->fresh()->is_continue_allowed);
    }

    /**
     * The chat of a new terminal, closed, with a terminal waiting to go on with it under the secret.
     */
    private function requestedChat(): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $data = RequestTerminalChatContinuationData::new('ABC123', hash('sha256', self::SECRET), 'laptop');

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));

        return $chat->fresh();
    }
}
