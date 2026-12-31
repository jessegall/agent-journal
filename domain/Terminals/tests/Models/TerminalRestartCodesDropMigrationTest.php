<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_03_23_120000_drop_terminal_restart_codes_table.php')]
final class TerminalRestartCodesDropMigrationTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_table_an_older_journal_left_goes_and_its_chats_stay(): void
    {
        $run = $this->startedChat();

        $create = 'domain/Terminals/database/migrations/2027_02_14_112358_create_terminal_restart_codes_table.php';
        $drop = 'domain/Terminals/database/migrations/2027_03_23_120000_drop_terminal_restart_codes_table.php';
        (require base_path($create))->up();

        (require base_path($drop))->up();

        $this->assertFalse(Schema::hasTable('terminal_restart_codes'));
        $this->assertSame($run->id, TerminalChat::query()->forRun($run->id)->sole()->driver_run_id);
    }
}
