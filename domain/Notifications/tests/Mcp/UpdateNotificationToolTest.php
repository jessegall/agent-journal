<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\NotificationsDomain;
use Domain\Notifications\Resources\NotificationResource;

#[Tests(UpdateNotificationTool::class)]
final class UpdateNotificationToolTest extends EngineTestCase
{
    public function test_the_notification_changes(): void
    {
        $notification = $this->notification();

        JournalServer::tool(UpdateNotificationTool::class, ['notification' => $notification->id, 'title' => 'Task 12 is done and merged'])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'title' => 'Task 12 is done and merged']);
    }

    private function notification(): NotificationResource
    {
        return $this->domain(NotificationsDomain::class)->create($this->actor(), new CreateNotificationData('Task 12 is done', 'The worker finished it.', '01JAAAAAAAAAAAAAAAAAAAAAAA'));
    }
}
