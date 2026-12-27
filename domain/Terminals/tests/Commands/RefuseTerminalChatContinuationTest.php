<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Drivers\Codex\TerminalDriver;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Terminals\Commands\ReconnectTerminalChat\ReconnectTerminalChatCommand;
use Domain\Terminals\Commands\RefuseTerminalChatContinuation\RefuseTerminalChatContinuationCommand;
use Domain\Terminals\Data\RefuseTerminalChatContinuationData;
use Domain\Terminals\Events\TerminalChatContinuationEnded;
use Domain\Terminals\Exceptions\TerminalChatContinuationRefused;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\WaitsForOwner;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefuseTerminalChatContinuationCommand::class)]
final class RefuseTerminalChatContinuationTest extends EngineTestCase
{
    use WaitsForOwner;

    public function test_a_denied_terminal_no_longer_waits_and_reads_that_it_was_denied(): void
    {
        Event::fake([TerminalChatContinuationEnded::class]);

        $chat = $this->waitingChat();

        $this->refuse($chat, 'ABC123');

        $this->assertFalse($chat->fresh()->isWaitingForOwner());
        Event::assertDispatched(TerminalChatContinuationEnded::class);

        $this->expectExceptionObject(TerminalChatContinuationRefused::refused());

        $this->dispatch(new ReconnectTerminalChatCommand(
            $chat->id,
            $chat->project_id,
            DriverRun::hashOf('a-new-token'),
            TerminalDriver::class,
            self::proofOf('ABC123'),
        ));
    }

    public function test_a_press_on_a_request_that_was_replaced_denies_nothing(): void
    {
        $chat = $this->waitingChat();

        $this->requestWith($chat, 'XYZ789');

        $this->assertThrows(
            fn () => $this->refuse($chat, 'ABC123'),
            TerminalChatContinuationRefused::class,
        );

        $this->assertTrue($chat->fresh()->isWaitingForOwner());
    }

    /**
     * The owner's press on Deny beside the code the page showed.
     */
    private function refuse(TerminalChat $chat, string $code): void
    {
        $data = RefuseTerminalChatContinuationData::new($code);

        $this->dispatch(new RefuseTerminalChatContinuationCommand($chat->id, $data));
    }
}
