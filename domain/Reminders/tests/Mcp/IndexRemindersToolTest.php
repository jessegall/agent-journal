<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Carbon\CarbonImmutable;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Mcp\Tools\IndexRemindersTool;

#[ToolTest(IndexRemindersTool::class)]
final class IndexRemindersToolTest extends EngineTestCase
{
    public function test_the_reminders_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->actor();

        foreach (['Release', 'Callback'] as $title) {
            $this->dispatch(
                new CreateReminderCommand(
                    CreateReminderData::new(title: $title, dueAt: CarbonImmutable::parse('2026-12-24T09:00:00+00:00')),
                ),
            );
        }

        JournalServer::tool(IndexRemindersTool::class, ['page_size' => 1])
            ->assertSee(['"title":"Callback"', '"total":2'])
            ->assertDontSee('"title":"Release"');

        JournalServer::tool(IndexRemindersTool::class, ['filter' => 'done'])->assertSee('"total":0');
        JournalServer::tool(IndexRemindersTool::class, ['filter' => 'waiting'])->assertSee('"total":2');
    }
}
