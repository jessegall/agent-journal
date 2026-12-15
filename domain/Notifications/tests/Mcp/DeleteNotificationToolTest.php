<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;

#[ToolTest(DeleteNotificationTool::class)]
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

        return $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]));
    }
}
