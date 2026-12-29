<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Actors\UserReader;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\DeferredDisplays;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends one RecordsChanged broadcast for every event group a committed command changed, to the channels of all
 * users, and one for every record a placed group changed in.
 */
#[Scoped]
#[DisplayOnly]
final readonly class RecordChangeBroadcaster
{
    /**
     * The most channels one request to the socket server may name.
     */
    private const int MOST_CHANNELS = 100;

    public function __construct(
        private Dispatcher $events,
        private LiveGroupCollector $pending,
        private RaisedGroupCollector $raised,
        private UserReader $users,
        private DeferredDisplays $displays,
    ) {}

    /**
     * Notes the groups the event belongs to and where it happened; they are broadcast once the command's messages are
     * all sent.
     */
    public function handle(BusMessage $event): void
    {
        $names = LiveGroup::broadcastNamesOf($event);

        $this->pending->add($names);
        $this->raised->add($names);
    }

    /**
     * Broadcasts the change of each noted group to every user, in one request for all of them, once however many events
     * changed it. The commands of one batch of hooks share a broadcast at its end.
     */
    public function broadcast(): void
    {
        if ($this->displays->keepForLast(self::class, $this->broadcast(...))) {
            return;
        }

        $groups = $this->pending->pullAll();

        if ($groups === []) {
            return;
        }

        foreach (array_chunk($this->users->ids(), self::MOST_CHANNELS) as $userIds) {
            foreach ($groups as $group) {
                $this->events->dispatch(new RecordsChanged($userIds, $group, $this->raised->actionId));
            }
        }
    }
}
