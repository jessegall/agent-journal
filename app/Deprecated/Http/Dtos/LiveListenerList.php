<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Dtos;

use App\Deprecated\Http\Contracts\LivePageData;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\InboxAccessEnded;
use App\Deprecated\Http\Events\ProtectedViewInvalidated;
use App\Deprecated\Http\UserChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Inertia\SupportsLiveUpdates;
use Spatie\LaravelData\Dto;

/**
 * The broadcast events that refresh a live prop, by their broadcast names, on the one channel they arrive on.
 *
 * @deprecated
 */
final class LiveListenerList extends Dto
{
    /**
     * @param  list<string>  $events
     */
    private function __construct(public readonly array $events, public readonly PrivateChannel $channel) {}

    /**
     * What changes the shell's navigation and counts: a change of any list, an inbox the viewer lost, or a protected
     * view it must drop, on its own journal.user channel.
     */
    public static function navigationChanges(string $userId): self
    {
        return self::of($userId, [...PageData::LISTS, InboxAccessEnded::class, ProtectedViewInvalidated::class]);
    }

    /**
     * Exactly these events, on the viewer's own journal.user channel: an event class, or a page's data whose change
     * is broadcast under its own name.
     *
     * @param  list<class-string|LivePageData|string>  $events
     */
    public static function of(string $userId, array $events): self
    {
        $names = array_map(self::eventName(...), $events);

        return new self($names, new PrivateChannel(UserChannel::nameFor($userId)));
    }

    public static function forData(string $userId, LivePageData $data): self
    {
        return new self([$data->eventName()], new PrivateChannel(UserChannel::nameFor($userId)));
    }

    /**
     * @param  class-string|LivePageData|string  $event  an event class, page data, or an event's broadcast name
     */
    private static function eventName(string|LivePageData $event): string
    {
        if (self::isLivePageData($event)) {
            return $event->eventName();
        }

        $name = $event.'::NAME';

        if (self::hasDefinedEvent($name)) {
            return (string) constant($name);
        }

        return $event;
    }

    /**
     * Marks the prop live on these events and this channel.
     *
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @return T
     */
    public function mark(SupportsLiveUpdates $value): SupportsLiveUpdates
    {
        return $value->live($this->events, $this->channel);
    }

    /**
     * @phpstan-assert-if-true LivePageData $event
     */
    private static function isLivePageData(string|LivePageData $event): bool
    {
        return $event instanceof LivePageData;
    }

    private static function hasDefinedEvent(string $name): bool
    {
        return (bool) (defined($name));
    }
}
