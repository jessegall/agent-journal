<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Resources\ReminderResource;

#[ToolTest(UpdateReminderTool::class)]
final class UpdateReminderToolTest extends EngineTestCase
{
    private const string SAMPLE_VALIDATE_THE_RELEASE = 'Check the release notes';

    public function test_the_reminder_changes(): void
    {
        $reminder = $this->reminder();

        JournalServer::tool(UpdateReminderTool::class, [
            'reminder' => $reminder->id,
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('reminders', [
            'id' => $reminder->id,
            'title' => self::SAMPLE_VALIDATE_THE_RELEASE,
        ]);
    }

    private function reminder(): ReminderResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateReminderCommand(
                CreateReminderData::new(
                    title: 'Check the release',
                    dueAt: CarbonImmutable::parse('2026-12-11T09:00:00+00:00'),
                ),
            ),
        );
    }
}
