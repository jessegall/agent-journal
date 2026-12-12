<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\NotificationsStore;
use Domain\Notifications\Resources\NotificationResource;

#[Tests(DeleteNotificationTool::class)]
final class DeleteNotificationToolTest extends EngineTestCase
{
    public function test_the_notification_goes(): void
    {
        $notification = $this->notification();

        JournalServer::tool(DeleteNotificationTool::class, ['notification' => $notification->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    private function notification(): NotificationResource
    {
        $this->actor();

        return $this->domain(NotificationsStore::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
