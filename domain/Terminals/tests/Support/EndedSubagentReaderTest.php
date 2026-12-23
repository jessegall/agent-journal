<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\EndedSubagentReader;
use Domain\Terminals\Tests\Concerns\DispatchesLocalSubagents;
use Illuminate\Support\Str;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(EndedSubagentReader::class)]
final class EndedSubagentReaderTest extends EngineTestCase
{
    use DispatchesLocalSubagents;

    public function test_a_subagent_is_over_minutes_after_its_program_ended_and_an_agent_of_a_user_never_is(): void
    {
        $parent = $this->startedParent();

        $this->dispatchedBy($parent);

        $chat = TerminalChat::query()->whereKeyNot($parent->id)->sole();
        $runIds = [$chat->driver_run_id, $parent->driver_run_id, (string) Str::ulid()];
        $reader = $this->app->make(EndedSubagentReader::class);

        $this->travel(1)->hours();
        $this->assertSame([], $reader->endedAmong($runIds));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
        $this->dispatch(new DisconnectTerminalChatCommand($parent->id));
        $this->assertSame([], $reader->endedAmong($runIds));

        $this->travel(6)->minutes();
        $this->assertSame([$chat->driver_run_id], $reader->endedAmong($runIds));
    }
}
