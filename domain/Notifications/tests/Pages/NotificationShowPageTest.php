<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Http\Support\SafeMarkdown;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(NotificationShowPage::class)]
final class NotificationShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsNotifications;

    public function test_the_notification_shows_beside_the_list_with_the_name_of_who_it_is_for(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->get("/notifications/{$notification->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notifications/Index')
            ->where('selectedKey', $notification->id)
            ->where('detail.component.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('notifications.from_notification.with_meta', ['number' => $notification->number]))
            ->where('reader.title', $notification->title)
            ->missing('reader.state')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf($notification->text))
            ->where('reader.fields', [])
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', __('notifications.action.label.mark_read'))
            )));
    }

    public function test_deleting_the_notification_asks_with_its_title(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $menu = $this->menuOn($this->get("/notifications/{$notification->id}"));
        $delete = array_last($menu['groups'])['items'][0]['action']['page'];

        $question = __('notifications.actions.delete_question', ['name' => $notification->title]);

        $this->assertSame($question, $delete['confirm']);
    }

    public function test_an_unknown_notification_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/notifications/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_every_user_opens_the_notification(): void
    {
        $this->actor();

        $recipient = $this->newActor();
        $sent = $this->notificationFor($recipient->actorId());

        $this->get(route('notifications.show', $sent->id))->assertOk();

        $this->actingAs($recipient)->get(route('notifications.show', $sent->id))->assertOk();
    }
}
