<?php

declare(strict_types=1);

namespace App\Http\Contracts;

use App\Http\Dtos\LiveListenerList;
use App\Http\Enums\PageData;
use Closure;
use Inertia\LiveProp;
use Inertia\SupportsLiveUpdates;
use PhpOption\Option;

/**
 * What the domains use of the Web area's live props: page props read again over Reverb whenever the viewer's page
 * changes, so a page waits for a change instead of polling for it.
 */
interface LiveValueMarker
{
    /**
     * A prop read on every visit that does not leave it out.
     */
    public function value(Closure $read): LiveProp|Closure;

    /**
     * Marks the props live on the viewer's channel, read again when it reports a change.
     */
    public function readOn(PageData $data, Closure $read): LiveProp|Closure;

    /**
     * The version of the live props the page was rendered with.
     */
    public function version(PageData $data): LiveProp|Closure;

    /**
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @return T
     */
    public function mark(SupportsLiveUpdates $value): SupportsLiveUpdates;

    /**
     * A prop Inertia reads again on exactly these events of the viewer's channel; a guest gets the value read at once.
     *
     * @param  list<class-string|LivePageData|string>  $events
     */
    public function on(Closure $read, array $events): mixed;

    /**
     * The viewer's listeners for exactly these events on its own channel; none for a guest.
     *
     * @param  list<class-string|LivePageData|string>  $events
     * @return Option<LiveListenerList>
     */
    public function listenersOn(array $events): Option;

    /**
     * The prop marked live on exactly these events of the viewer's channel; a guest's as it is.
     *
     * @template T of SupportsLiveUpdates
     *
     * @param  T  $value
     * @param  list<class-string|LivePageData|string>  $events
     * @return T
     */
    public function markOn(SupportsLiveUpdates $value, array $events): SupportsLiveUpdates;
}
