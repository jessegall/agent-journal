<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Drivers\Data\TerminalProcessWorkData;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Terminals\Dto\WaiterAbilities;
use Domain\Terminals\Dto\WaiterReply;
use Domain\Terminals\Enums\LineRoom;
use Domain\Terminals\Support\DriverLineTaker;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverLineTaker::class)]
final class DriverLineTakerTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_line_waits_until_the_waiter_has_room_and_the_driver_is_done_and_comes_once(): void
    {
        $run = $this->startedChat();
        $notice = HoldAgentNoticeData::new('message:7', 'Message 7 waits for you.');

        $this->dispatch(new HoldAgentNoticeCommand($run->actorId, $notice));

        $this->assertFalse($this->hasLine($run, LineRoom::Full, isWorking: false));
        $this->assertFalse($this->hasLine($run, LineRoom::Free, isWorking: true));
        $this->assertTrue($this->hasLine($run, LineRoom::Free, isWorking: false));
        $this->assertFalse($this->hasLine($run, LineRoom::Free, isWorking: false));
    }

    /**
     * Whether the answer of a waiter that types no settings gets a line.
     */
    private function hasLine(DriverRunContract $run, LineRoom $room, bool $isWorking): bool
    {
        $waiter = new WaiterAbilities(true, true, false, $room);
        $reply = new WaiterReply(new TerminalProcessWorkData([], []));

        return $this->domain(DriverLineTaker::class)->addTo($reply, $run, $waiter, $isWorking)->line->isDefined();
    }
}
