<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Pages;

use App\Http\Support\SafeMarkdown;
use Domain\Notifications\Http\Pages\NotificationShowPage;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\ReloadRequest;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotificationShowPage::class)]
final class NotificationShowPageTest extends EngineTestCase
{
    use SeedsNotifications;

    public function test_the_notification_shows_beside_the_list_with_the_name_of_who_it_is_for(): void
    {
        $notification = $this->notificationFor($this->actor()->actorId());

        $this->get("/notifications/{$notification->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $notification->id)
            ->where('detail.component.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('notifications.from_notification.with_meta', ['number' => $notification->number]))
            ->where('reader.title', $notification->title)
            ->missing('reader.state')
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf($notification->text))
            ->where('reader.fields', [])
            ->where('reader.menu.groups.0.items.0.label', __('notifications.action.label.mark_read')));
    }

    public function test_an_unknown_notification_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/notifications/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    public function test_only_the_recipient_opens_the_notification(): void
    {
        $this->actor();

        $recipient = $this->newActor();
        $sent = $this->notificationFor($recipient->actorId());

        $this->withExceptionHandling();
        $this->get(route('notifications.show', $sent->id))->assertNotFound();

        $this->actingAs($recipient)->get(route('notifications.show', $sent->id))->assertOk();
    }

    public function test_who_made_a_notification_for_somebody_else_reads_it_on_no_partial_visit(): void
    {
        $sender = $this->actor();

        $recipient = $this->newActor();
        $address = route('notifications.show', $this->notificationFor($recipient->actorId())->id);

        $this->actingAs($recipient)->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('reader', fn (AssertableInertia $reload) => $reload->has('reader.title')));

        $this->withExceptionHandling()->actingAs($sender);

        $reload = new ReloadRequest($address, 'list/Index', (string) Inertia::getVersion(), 'reader');

        $reload()->assertNotFound();
    }
}
