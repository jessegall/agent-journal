<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;

#[ToolTest(UpdateNotificationTool::class)]
final class UpdateNotificationToolTest extends EngineTestCase
{
    private const string SAMPLE_TASK_12_IS = 'Task 12 is done and merged';

    public function test_the_notification_changes(): void
    {
        $notification = $this->notification();

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [
                $notification->id,
            ],
            'title' => self::SAMPLE_TASK_12_IS,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', ['id' => $notification->id, 'title' => self::SAMPLE_TASK_12_IS]);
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
