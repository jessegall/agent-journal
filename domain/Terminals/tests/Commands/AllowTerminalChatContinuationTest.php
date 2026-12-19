<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Data\ContinuationProofData;
use Domain\Terminals\Data\RequestTerminalChatContinuationData;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[CommandTest(AllowTerminalChatContinuationCommand::class)]
final class AllowTerminalChatContinuationTest extends EngineTestCase
{
    use StartsTerminalChats;

    /**
     * The secret.
     */
    private const string SECRET = 'the-secret-of-the-terminal';

    public function test_the_owner_allows_the_waiting_terminal(): void
    {
        $chat = $this->requestedChat();

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, self::allowOf('ABC123')));

        $this->assertTrue($chat->fresh()->is_continue_allowed);
    }

    public function test_an_request_that_ran_out_cannot_be_allowed(): void
    {
        $chat = $this->requestedChat();

        $this->travel(TerminalChat::CONTINUE_MINUTES + 1)->minutes();

        $this->expectException(TerminalChatContinuationRefused::class);

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, self::allowOf('ABC123')));
    }

    public function test_a_press_on_a_request_that_was_replaced_is_refused(): void
    {
        $chat = $this->requestedChat();

        $data = RequestTerminalChatContinuationData::from([
            'continueCode' => 'XYZ789',
            'continueSecretDigest' => hash('sha256', 'another-secret'),
            'continueMachine' => 'desktop',
        ]);

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));

        $this->expectExceptionObject(TerminalChatContinuationRefused::anotherRequest());

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, self::allowOf('ABC123')));
    }

    /**
     * The owner's press on the request whose code the page showed.
     */
    private static function allowOf(string $code): AllowTerminalChatContinuationData
    {
        return AllowTerminalChatContinuationData::from(['continueCode' => $code]);
    }

    /**
     * The chat of a new terminal, closed, with a terminal waiting to go on with it under the secret.
     */
    private function requestedChat(): TerminalChat
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->firstOrFail();

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $data = RequestTerminalChatContinuationData::from([
            'continueCode' => 'ABC123',
            'continueSecretDigest' => hash('sha256', self::SECRET),
            'continueMachine' => 'laptop',
        ]);

        $this->dispatch(new RequestTerminalChatContinuationCommand($chat->id, $data));

        return $chat->fresh();
    }

    /**
     * The command that goes on with the chat under the secret, with the version the terminal showed and its program's new
     * token.
     */
    private static function reconnectOf(TerminalChat $chat, int $version, string $token = 'a-new-token'): ReconnectTerminalChatCommand
    {
        $proof = ContinuationProofData::from([
            'secretDigest' => hash('sha256', self::SECRET),
            'version' => $version,
        ]);

        $tokenHash = DriverRun::hashOf($token);

        return new ReconnectTerminalChatCommand($chat->id, $chat->project_id, $tokenHash, TerminalDriver::class, $proof);
    }
}
