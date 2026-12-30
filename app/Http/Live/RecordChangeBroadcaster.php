<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserReader;
use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\DeferredDisplays;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;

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

    /**
     * The record a group names at its end.
     */
    private const string NAMED_RECORD = '/@(([a-z_]+):([0-9a-z]{26}))$/';

    public function __construct(
        private Dispatcher $events,
        private LiveGroupCollector $pending,
        private RaisedGroupCollector $raised,
        private UserReader $users,
        private DeferredDisplays $displays,
        private RecordTypeRegistry $records,
        private ActorResolver $actors,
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

        $userIds = $this->users->ids();
        $told = [];

        foreach ($groups as $group) {
            // One change names several groups of the same record, whose readers are worked out once.
            $record = Str::match(self::NAMED_RECORD, $group);
            $told[$record] ??= $this->readersOf($group, $userIds);

            foreach (array_chunk($told[$record], self::MOST_CHANNELS) as $readers) {
                $this->events->dispatch(new RecordsChanged($readers, $group, $this->raised->actionId));
            }
        }
    }

    /**
     * Those of the users who are told of the group, which is all unless it names a record only its viewers may see.
     *
     * @param  string  $group
     * @param  list<string>  $userIds
     * @return list<string>
     */
    private function readersOf(string $group, array $userIds): array
    {
        if (preg_match(self::NAMED_RECORD, $group, $named) !== 1) {
            return $userIds;
        }

        $record = new RecordReference($named[2], $named[3]);

        if (! in_array($record->type, $this->records->viewerOnlyTypes(), true)) {
            return $userIds;
        }

        // A record that is gone opens nothing, and its pages still need the news that it went.
        if ($this->records->findRecord($record)->isEmpty()) {
            return $userIds;
        }

        return array_values(array_filter(
            $userIds,
            fn (string $userId): bool => $this->records->closedTo($this->actors->actorOf($userId), [$record]) === [],
        ));
    }
}
