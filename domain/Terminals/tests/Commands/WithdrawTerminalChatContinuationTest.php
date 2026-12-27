<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\AllowTerminalChatContinuation\AllowTerminalChatContinuationCommand;
use Domain\Terminals\Commands\WithdrawTerminalChatContinuation\WithdrawTerminalChatContinuationCommand;
use Domain\Terminals\Data\AllowTerminalChatContinuationData;
use Domain\Terminals\Events\TerminalChatContinuationEnded;
use Domain\Terminals\Jobs\EndLongWait;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\WaitsForOwner;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawTerminalChatContinuationCommand::class)]
#[CoversClass(EndLongWait::class)]
final class WithdrawTerminalChatContinuationTest extends EngineTestCase
{
    use WaitsForOwner;

    public function test_a_terminal_that_leaves_no_longer_waits_also_once_it_was_allowed(): void
    {
        Event::fake([TerminalChatContinuationEnded::class]);

        $chat = $this->waitingChat();
        $allow = AllowTerminalChatContinuationData::new('ABC123');

        $this->dispatch(new AllowTerminalChatContinuationCommand($chat->id, $allow));

        $this->withdraw($chat, 'ABC123');

        $this->assertFalse($chat->fresh()->isTerminalComing());
        $this->assertTrue($chat->fresh()->continue_code->isEmpty());
        Event::assertDispatched(TerminalChatContinuationEnded::class);
    }

    public function test_a_terminal_that_leaves_ends_no_wait_of_a_later_one(): void
    {
        $chat = $this->waitingChat();

        $this->requestWith($chat, 'XYZ789');
        $this->withdraw($chat, 'ABC123');

        $this->assertSame('XYZ789', $chat->fresh()->continue_code->get());
        $this->assertTrue($chat->fresh()->isWaitingForOwner());
    }

    public function test_a_wait_nobody_answers_ends_by_itself(): void
    {
        Queue::fake([EndLongWait::class]);

        $chat = $this->waitingChat();
        $wait = Queue::pushed(EndLongWait::class)->sole();

        $this->app->call([$wait, 'handle']);

        $this->assertTrue($chat->fresh()->isWaitingForOwner());

        $this->travel(TerminalChat::CONTINUE_MINUTES)->minutes();
        $this->app->call([$wait, 'handle']);

        $this->assertTrue($chat->fresh()->continue_until->isEmpty());
    }

    /**
     * Has the terminal that shows the code leave.
     */
    private function withdraw(TerminalChat $chat, string $code): void
    {
        $this->dispatch(new WithdrawTerminalChatContinuationCommand($chat->id, self::digestOf($code)));
    }
}
