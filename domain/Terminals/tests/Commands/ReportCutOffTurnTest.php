<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\ReportCutOffTurn\ReportCutOffTurnCommand;
use Domain\Terminals\Events\TerminalTurnCutOff;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportCutOffTurnCommand::class)]
final class ReportCutOffTurnTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_a_cut_off_turn_is_reported_for_the_agent_of_the_terminal(): void
    {
        $this->startedClaudeChat();

        $chat = TerminalChat::query()->sole();

        $this->recordEvents();
        $this->dispatch(new ReportCutOffTurnCommand($chat->id));

        $this->assertRaised(TerminalTurnCutOff::class);
    }
}
