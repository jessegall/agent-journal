<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2028_02_13_100000_keep_the_start_of_a_terminal_machine.php')]
final class MachineStartMigrationTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_install_and_upgrade_keep_existing_chats_without_a_machine_start(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $this->assertTrue($chat->machine_start->isEmpty());

        $migration = require base_path('domain/Terminals/database/migrations/2028_02_13_100000_keep_the_start_of_a_terminal_machine.php');

        $migration->down();

        $migration->up();

        $this->assertTrue($chat->refresh()->machine_start->isEmpty());
        $this->assertSame($run->id, $chat->driver_run_id);
    }
}
