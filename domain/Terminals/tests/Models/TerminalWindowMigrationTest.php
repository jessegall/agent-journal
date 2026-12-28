<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_12_112302_keep_whether_a_terminal_chat_has_a_window.php')]
final class TerminalWindowMigrationTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_install_and_upgrade_distinguish_terminal_windows_from_headless_runs(): void
    {
        $parent = $this->startedParent();
        $assignment = $this->dispatchedBy($parent);
        $child = TerminalChat::query()->inInbox($assignment->inboxId)->sole();

        $this->assertTrue($parent->has_terminal_window);
        $this->assertFalse($child->has_terminal_window);

        $migration = require base_path('domain/Terminals/database/migrations/2027_02_12_112302_keep_whether_a_terminal_chat_has_a_window.php');
        $migration->down();
        $migration->up();

        $this->assertTrue($parent->refresh()->has_terminal_window);
        $this->assertFalse($child->refresh()->has_terminal_window);
    }
}
