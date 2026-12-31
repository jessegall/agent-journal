<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use App\Engine\Drivers\Enums\ToolType;
use Domain\Terminals\Commands\NoteTerminalNeeded\NoteTerminalNeededCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RefusedTools;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteTerminalNeededCommand::class)]
final class NoteTerminalNeededTest extends EngineTestCase
{
    use TakesStarts;

    public function test_a_run_without_a_terminal_is_noted_at_its_first_refused_tool_only(): void
    {
        [$key, $chat] = $this->waitingChat();

        $this->withToken($key)
            ->postJson('/terminal/starts/'.strtolower($chat->id), $this->takingOf($chat), $this->machineHeader())
            ->assertOk();

        $running = $chat->fresh();
        $refused = $this->app->make(RefusedTools::class);

        $this->assertTrue($refused->takeFirst($running->driver_run_id, ToolType::Read)->isEmpty());
        $this->assertSame($chat->id, $refused->takeFirst($running->driver_run_id, ToolType::Write)->get());
        $this->assertTrue($refused->takeFirst($running->driver_run_id, ToolType::Write)->isEmpty());

        $this->dispatch(new NoteTerminalNeededCommand($chat->id));

        $this->assertTrue(TerminalChat::query()->findOrFail($chat->id)->needs_terminal);
    }
}
