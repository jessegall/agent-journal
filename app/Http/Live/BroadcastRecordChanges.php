<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Models\User;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends a RecordsChanged broadcast for every event group a domain event belongs to, to every signed-in person's channel.
 */
final readonly class BroadcastRecordChanges
{
    public function __construct(private Dispatcher $events) {}

    /**
     * Broadcasts the change of each of the event's groups to every person.
     */
    public function handle(BusMessage $event): void
    {
        $groups = LiveGroup::namesOf($event);

        if ($groups === []) {
            return;
        }

        foreach (User::query()->pluck('id') as $userId) {
            foreach ($groups as $group) {
                $this->events->dispatch(new RecordsChanged((string) $userId, $group));
            }
        }
    }
}
