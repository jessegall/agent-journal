<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Notifications\Events\NotificationUpdated;
use Domain\Notifications\Mcp\Tools\UpdateNotificationTool;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateNotificationTool::class)]
final class UpdateNotificationToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsNotifications;

    private const string NEW_TITLE = 'Task 12 is done and merged';

    public function test_the_notification_changes(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [$notification->id],
            'title' => self::NEW_TITLE,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'title' => self::NEW_TITLE,
        ]);
    }

    public function test_one_notification_of_somebody_else_leaves_both_as_they_were(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $viewed = $this->notificationFor($agent->actorId());
        $hidden = $this->notificationFor($this->newActor()->actorId());
        $change = [
            'notifications' => [$viewed->id, $hidden->id],
            'title' => self::NEW_TITLE,
        ];

        $this->asActor($agent, fn () => JournalServer::tool(UpdateNotificationTool::class, $change)
            ->assertHasErrors([__('core.policy.unavailable')]));

        foreach ([$viewed, $hidden] as $notification) {
            $this->assertDatabaseHas('notifications', [
                'id' => $notification->id,
                'title' => $notification->title,
            ]);
        }

        JournalServer::tool(UpdateNotificationTool::class, $change)->assertHasNoErrors();
    }

    public function test_an_unknown_notification_gives_the_same_answer(): void
    {
        $this->actor();

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => ['01JZZZZZZZZZZZZZZZZZZZZZZZ'],
            'title' => self::NEW_TITLE,
        ])->assertHasErrors([__('core.policy.unavailable')]);
    }

    public function test_a_number_and_no_notification_at_all_are_refused(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        foreach ([[(string) $notification->number], []] as $chosen) {
            JournalServer::tool(UpdateNotificationTool::class, [
                'notifications' => $chosen,
                'title' => self::NEW_TITLE,
            ])->assertHasErrors();
        }

        $this->assertDatabaseMissing('notifications', ['title' => self::NEW_TITLE]);
    }

    public function test_a_notification_named_twice_changes_once(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->recordEvents();

        JournalServer::tool(UpdateNotificationTool::class, [
            'notifications' => [$notification->id, $notification->id],
            'title' => self::NEW_TITLE,
        ])->assertHasNoErrors();

        $this->assertRaisedTimes(NotificationUpdated::class, 1);
    }
}
