<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;

#[ToolTest(CreateReminderTool::class)]
final class CreateReminderToolTest extends EngineTestCase
{
    private const string SAMPLE_VALIDATE_THE_RELEASE = 'Check the release';

    public function test_a_reminder_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateReminderTool::class, [
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
            'due_at' => '2026-12-11T09:00:00+00:00',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('reminders', ['title' => self::SAMPLE_VALIDATE_THE_RELEASE]);
    }

    public function test_a_due_time_in_utc_is_taken_and_one_nobody_can_read_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateReminderTool::class, [
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
            'due_at' => '2026-12-11T09:00:00Z',
        ])->assertHasNoErrors();

        JournalServer::tool(CreateReminderTool::class, [
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
            'due_at' => 'tomorrow at ten',
        ])->assertHasErrors();

        $this->assertDatabaseCount('reminders', 1);
    }
}
