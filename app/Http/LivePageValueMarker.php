<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Actors\CurrentUser;
use App\Http\Contracts\LivePageValueMarker as LivePagePropsContract;
use App\Http\Dtos\LiveListenerList;
use App\Http\Enums\PageData;
use App\Http\Pages\Resolvers\UserResolver;
use Closure;
use Inertia\LiveProp;
use Inertia\ResponseFactory;
use Inertia\SupportsLiveUpdates;
use PhpOption\Option;

/**
 * Inertia props that refresh when the viewer's page changes: each is marked live on the viewer's own channel, and a
 * guest, who has no channel, gets the same prop unmarked.
 */
final readonly class LivePageValueMarker implements LivePagePropsContract
{
    public function __construct(private UserResolver $users, private ResponseFactory $inertia) {}

    /**
     * A prop read on every visit that does not leave it out.
     */
    public function value(Closure $read): LiveProp|Closure
    {
        return $this->listeners()
            ->map(fn (LiveListenerList $listeners) => $this->inertia->live($read, $listeners->events, $listeners->channel))
            ->getOrElse($read);
    }

    public function version(PageData $data): LiveProp|Closure
    {
        return $this->readOn($data, $this->readVersion(...));
    }

    /**
     * A prop Inertia reads again on exactly these events of the viewer's channel; a guest, who has no channel, gets
     * the value read at once.
     *
     * @param  list<class-string|PageData|string>  $events
     */
    public function on(Closure $read, array $events): mixed
    {
        return $this->users->resolve()
            ->map(fn (CurrentUser $user) => $this->liveFor($user, $read, $events))
            ->getOrCall($read);
    }

    /**
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @return T
     */
    public function mark(SupportsLiveUpdates $value): SupportsLiveUpdates
    {
        $marked = $this->listeners()->map(fn (LiveListenerList $listeners) => $listeners->mark($value));

        return $marked->getOrElse($value);
    }

    public function readOn(PageData $data, Closure $read): LiveProp|Closure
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
     * @param  list<class-string|PageData|string>  $events
     * @return T
     */
    public function markOn(SupportsLiveUpdates $value, array $events): SupportsLiveUpdates
    {
        return $this->users->resolve()
            ->map(fn (CurrentUser $user) => LiveListenerList::of($user->id, $events)->mark($value))
            ->getOrElse($value);
    }

    /**
     * @param  list<class-string|PageData|string>  $events
     */
    private function liveFor(CurrentUser $user, Closure $read, array $events): LiveProp
    {
        $listeners = LiveListenerList::of($user->id, $events);

        return $this->inertia->live(new ReadOnce($read), $listeners->events, $listeners->channel);
    }

    private function readFor(CurrentUser $user, PageData $data, Closure $read): LiveProp
    {
        $listeners = LiveListenerList::forData($user->id, $data);

        return $this->inertia->live($read, $listeners->events, $listeners->channel);
    }

    private function readVersion(): string
    {
        return (string) hrtime(true);
    }

    /**
     * @return Option<LiveListenerList>
     */
    private function listeners(): Option
    {
        return $this->users->resolve()->map(fn (CurrentUser $user) => LiveListenerList::pageChanges($user->id));
    }
}
