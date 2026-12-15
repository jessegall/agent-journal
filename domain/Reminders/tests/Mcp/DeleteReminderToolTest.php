<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\RemindersApi;
use Domain\Reminders\Resources\ReminderResource;

#[ToolTest(DeleteReminderTool::class)]
final class DeleteReminderToolTest extends EngineTestCase
{
    public function test_the_reminder_goes(): void
    {
        $reminder = $this->reminder();

        JournalServer::tool(DeleteReminderTool::class, ['reminder' => $reminder->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('reminders', ['id' => $reminder->id]);
    }

    private function reminder(): ReminderResource
    {
        $this->actor();

        return $this->domain(RemindersApi::class)->create(CreateReminderData::from([
            'title' => 'Check the release',
            'dueAt' => CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
        ]));
    }
}
