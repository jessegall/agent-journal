<?php

declare(strict_types=1);

namespace Domain\Reminders\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Carbon\CarbonImmutable;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\RemindersDomain;
use Domain\Reminders\Resources\ReminderResource;

#[Tests(UpdateReminderTool::class)]
final class UpdateReminderToolTest extends EngineTestCase
{
    public function test_the_reminder_changes(): void
    {
        $reminder = $this->reminder();

        JournalServer::tool(UpdateReminderTool::class, ['reminder' => $reminder->id, 'title' => 'Check the release notes'])->assertHasNoErrors();

        $this->assertDatabaseHas('reminders', ['id' => $reminder->id, 'title' => 'Check the release notes']);
    }

    private function reminder(): ReminderResource
    {
        return $this->domain(RemindersDomain::class)->create($this->actor(), new CreateReminderData('Check the release', CarbonImmutable::parse('2026-12-11T09:00:00+00:00')));
    }
}
