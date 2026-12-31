<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_14_112358_create_terminal_restart_codes_table.php')]
final class TerminalRestartCodesMigrationTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_table_an_older_journal_filled_stays_beside_its_chats(): void
    {
        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $path = 'domain/Terminals/database/migrations/2027_02_14_112358_create_terminal_restart_codes_table.php';
        $migration = require base_path($path);
        $migration->down();
        $migration->up();

        $this->assertTrue(Schema::hasTable('terminal_restart_codes'));
        $this->assertSame($run->id, $chat->fresh()->driver_run_id);
    }
}
