<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use App\Engine\Options\Some;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\RestartCodeStore;
use Domain\Terminals\Support\TerminalSecret;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_14_112358_create_terminal_restart_codes_table.php')]
final class TerminalRestartCodesMigrationTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_an_existing_chat_can_receive_a_restart_grant_after_upgrade(): void
    {
        $this->assertTrue(Schema::hasTable('terminal_restart_codes'));

        $run = $this->startedChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $path = 'domain/Terminals/database/migrations/2027_02_14_112358_create_terminal_restart_codes_table.php';
        $migration = require base_path($path);
        $migration->down();
        $migration->up();

        $store = $this->app->make(RestartCodeStore::class);
        $code = $store->give($chat->id);
        $digest = TerminalSecret::digestOf($code);

        $this->assertTrue($store->take($chat->id, new Some($digest)));
        $this->assertSame($run->id, $chat->fresh()->driver_run_id);
    }
}
