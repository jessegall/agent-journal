<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\MessagesSent;
use App\Models\User;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends one RecordsChanged broadcast for every event group a committed command changed, to every signed-in user's
 * channel.
 */
final readonly class RecordChangeBroadcaster
{
    public function __construct(private Dispatcher $events, private LiveGroupCollector $pending) {}

    /**
     * Notes the groups the event belongs to; they are broadcast once the command's messages are all sent.
     */
    public function handle(BusMessage $event): void
    {
        $this->pending->add(LiveGroup::namesOf($event));
    }

    /**
     * Broadcasts the change of each noted group to every user, each once however many events changed it.
     */
    public function broadcast(MessagesSent $sent): void
    {
        $groups = $this->pending->pullAll();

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
