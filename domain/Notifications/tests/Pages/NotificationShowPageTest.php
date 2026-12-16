<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Support\SafeMarkdown;
use Domain\Notifications\Data\CreateNotificationData;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\NotificationsApi;
use Domain\Notifications\Resources\NotificationResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(NotificationShowPage::class)]
final class NotificationShowPageTest extends EngineTestCase
{
    public function test_the_notification_shows_beside_the_list_with_the_name_of_who_it_is_for(): void
    {
        $notification = $this->notification();

        $this->get("/notifications/{$notification->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $notification->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('notifications.from_notification.with_meta', ['number' => $notification->number]))
            ->where('reader.title', 'Task 12 is done')
            ->where('reader.state.label', 'Unread')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('The worker finished it.'))
            ->where('reader.fields', [])
            ->where('reader.menu.groups.0.items.0.label', __('notifications.action.label.mark_read')));
    }

    public function test_an_unknown_notification_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/notifications/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function notification(): NotificationResource
    {
        $actor = $this->actor();

        return $this->domain(NotificationsApi::class)->create(CreateNotificationData::from([
            'title' => 'Task 12 is done',
            'text' => 'The worker finished it.',
            'recipient' => $actor->getKey(),
        ]));
    }
}
