<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Tests\Support\SeedsNotifications;

#[ToolTest(DeleteNotificationTool::class)]
final class DeleteNotificationToolTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_notification_goes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        JournalServer::tool(DeleteNotificationTool::class, ['notification' => $notification->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }
}
