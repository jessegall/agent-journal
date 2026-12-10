<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Actors\CurrentUser;
use App\Deprecated\Http\Contracts\LivePageData;
use App\Deprecated\Http\Contracts\LiveValueMarker as LivePagePropsContract;
use App\Deprecated\Http\Dtos\LiveListenerList;
use App\Deprecated\Http\Pages\Resolvers\UserDataResolver;
use Closure;
use Inertia\LiveProp;
use Inertia\ResponseFactory;
use Inertia\SupportsLiveUpdates;
use PhpOption\Option;
use App\Deprecated\Http\ReadOnce;

/**
 * Inertia props that refresh on the events named for them: each is marked live on the viewer's own channel, and a
 * guest, who has no channel, gets the same prop unmarked.
 *
 * @deprecated
 */
final readonly class LiveValueMarker implements LivePagePropsContract
{
    public function __construct(private UserDataResolver $users, private ResponseFactory $inertia) {}

    /**
     * A prop Inertia reads again on exactly these events of the viewer's channel; a guest, who has no channel, gets
     * the value read at once.
     *
     * @param  list<class-string|LivePageData|string>  $events
     */
    public function on(Closure $read, array $events): mixed
    {
        return $this->users->resolve()
            ->map(fn (CurrentUser $user) => $this->liveFor($user, $read, $events))
            ->getOrCall($read);
    }

    public function readOn(LivePageData $data, Closure $read): LiveProp|Closure
    {
        return $this->users->resolve()
            ->map(fn (CurrentUser $user) => $this->readFor($user, $data, $read))
            ->getOrElse($read);
    }

    /**
     * The prop marked live on exactly these events of the viewer's channel; a guest's as it is.
     *
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @param  list<class-string|LivePageData|string>  $events
     * @return T
     */
    public function markOn(SupportsLiveUpdates $value, array $events): SupportsLiveUpdates
    {
        return $this->listenersOn($events)
            ->map(fn (LiveListenerList $listeners) => $listeners->mark($value))
            ->getOrElse($value);
    }

    /**
     * @param  list<class-string|LivePageData|string>  $events
     * @return Option<LiveListenerList>
     */
    public function listenersOn(array $events): Option
    {
        return $this->users->resolve()->map(fn (CurrentUser $user) => LiveListenerList::of($user->id, $events));
    }

    /**
     * @param  list<class-string|LivePageData|string>  $events
     */
    private function liveFor(CurrentUser $user, Closure $read, array $events): LiveProp
    {
        $listeners = LiveListenerList::of($user->id, $events);

        return $this->inertia->live(new ReadOnce($read), $listeners->events, $listeners->channel);
    }

    private function readFor(CurrentUser $user, LivePageData $data, Closure $read): LiveProp
    {
        $listeners = LiveListenerList::forData($user->id, $data);

        return $this->inertia->live($read, $listeners->events, $listeners->channel);
    }
}
