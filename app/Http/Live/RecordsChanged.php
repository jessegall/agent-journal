<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast that records of one event group changed, such as NoteEvent, sent to the channels of its users. A
 * broadcast that cannot be sent is reported and stops no work.
 */
#[NamedByTheServer]
final readonly class RecordsChanged implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $userIds
     * @param  string  $group
     * @param  Option<string>  $actionId  the action of a page that made the change, by the id its browser gave it
     */
    public function __construct(
        public array $userIds,
        public string $group,
        public Option $actionId = new None(),
    ) {}

    /**
     * The channels of the users the change is sent to, in one request to the socket server.
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->userIds);
    }

    /**
     * The event group's name, which the live props listen for.
     */
    public function broadcastAs(): string
    {
        return $this->group;
    }

    /**
     * No data: the change is the message. Only the action that caused it is named, whose browser has the change already.
     *
     * @return array<string, string>
     */
    public function broadcastWith(): array
    {
        return $this->actionId->map(static fn (string $id): array => ['cause' => $id])->getOrElse([]);
    }
}
