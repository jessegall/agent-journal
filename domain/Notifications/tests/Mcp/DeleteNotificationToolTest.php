<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Mcp\Tools\DeleteNotificationTool;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteNotificationTool::class)]
final class DeleteNotificationToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotifications;

    public function test_the_notification_goes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        JournalServer::tool(DeleteNotificationTool::class, ['notification' => $notification->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_a_notification_of_somebody_else_stays(): void
    {
        $this->actor();

        $hidden = $this->notificationFor($this->newActor()->actorId());

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(
            DeleteNotificationTool::class,
            ['notification' => $hidden->id],
        )->assertHasErrors([__('core.policy.unavailable')]));

        $this->assertDatabaseHas('notifications', ['id' => $hidden->id]);

        JournalServer::tool(DeleteNotificationTool::class, ['notification' => $hidden->id])->assertHasNoErrors();
    }
}
