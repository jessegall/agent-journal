<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateNotificationTool::class)]
final class UpdateNotificationToolTest extends EngineTestCase
{
    use SeedsNotifications;

    private const string SAMPLE_TASK_12_IS = 'Task 12 is done and merged';

    public function test_the_notification_changes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [$notification->id],
            'title' => self::SAMPLE_TASK_12_IS,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'title' => self::SAMPLE_TASK_12_IS,
        ]);
    }

    public function test_one_notification_of_somebody_else_leaves_both_as_they_were(): void
    {
        $viewed = $this->notificationFor($this->actor()->actorId());
        $hidden = $this->notificationFor($this->newActor()->actorId());

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [$viewed->id, $hidden->id],
            'title' => self::SAMPLE_TASK_12_IS,
        ])->assertHasErrors([__('core.policy.unavailable')]);

        foreach ([$viewed, $hidden] as $notification) {
            $this->assertDatabaseHas('notifications', [
                'id' => $notification->id,
                'title' => $notification->title,
            ]);
        }
    }

    public function test_an_unknown_notification_gives_the_same_answer(): void
    {
        $this->actor();

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => ['01JZZZZZZZZZZZZZZZZZZZZZZZ'],
            'title' => self::SAMPLE_TASK_12_IS,
        ])->assertHasErrors([__('core.policy.unavailable')]);
    }

    public function test_a_number_and_no_notification_at_all_are_refused(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        foreach ([[(string) $notification->number], []] as $chosen) {
            JournalServer::tool(UpdateNotificationTool::class, [
                'notifications' => $chosen,
                'title' => self::SAMPLE_TASK_12_IS,
            ])->assertHasErrors();
        }

        $this->assertDatabaseMissing('notifications', ['title' => self::SAMPLE_TASK_12_IS]);
    }

    public function test_a_notification_named_twice_changes_once(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [$notification->id, $notification->id],
            'title' => self::SAMPLE_TASK_12_IS,
        ])->assertHasNoErrors();

        $this->assertRaisedTimes(NotificationUpdated::class, 1);
    }
}
