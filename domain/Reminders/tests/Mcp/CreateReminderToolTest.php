<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;

#[Tests(CreateReminderTool::class)]
final class CreateReminderToolTest extends EngineTestCase
{
    public function test_a_reminder_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateReminderTool::class, ['title' => 'Check the release', 'due_at' => '2026-12-11T09:00:00+00:00'])->assertHasNoErrors();

        $this->assertDatabaseHas('reminders', ['title' => 'Check the release']);
    }
}
