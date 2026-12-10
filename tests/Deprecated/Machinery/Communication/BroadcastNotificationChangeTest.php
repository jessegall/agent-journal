<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Communication;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Http\UserChannel;
use App\Messages\Listeners\BroadcastNotificationChange;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A committed change of a user's notifications reaches only that user's channel, under the event its notification
 * head is read again on; an agent's notifications reach no browser.
 */
#[TestsMachinery(BroadcastNotificationChange::class)]
final class BroadcastNotificationChangeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_users_new_notification_reaches_only_its_channel_under_the_head_event(): void
    {
        $this->journal->owner()->user('Member');
        Event::fake([LiveValueInvalidated::class]);

        $this->journal->notifyRunOutcomes('Owner', 1, 1);

        $owner = new PrivateChannel(UserChannel::nameFor($this->journal->ownerUser()->id))->name;
        Event::assertDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $event) => $event->broadcastAs() === PageData::Notifications->eventName()
                && array_map(fn (PrivateChannel $channel) => $channel->name, $event->broadcastOn()) === [$owner],
        );
    }

    public function test_an_agents_notification_reaches_no_browser(): void
    {
        $this->journal->owner()->installProfiles()->agent('Ada');
        Event::fake([LiveValueInvalidated::class]);

        $this->journal->notifyRunOutcomes('Ada', 1, 1);

        Event::assertNotDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $event) => $event->broadcastAs() === PageData::Notifications->eventName(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
