<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Inertia\LiveProp;

/**
 * A live prop whose events depend on what it shows, such as those of the records that are docked: they are worked out
 * only when the prop is sent, so a reload of another prop never reads them. With no events it is read with the page alone.
 */
final class LateLiveValue extends LiveProp
{
    use WorksOutEventsLate;

    /**
     * @param  Closure  $value
     * @param  Closure(): list<string>  $events
     * @param  PrivateChannel  $channel
     * @param  Option<int>  $pauseMilliseconds  the least time between two reloads
     */
    public function __construct(
        Closure $value,
        Closure $events,
        PrivateChannel $channel,
        Option $pauseMilliseconds = new None(),
    ) {
        $this->events = $events;
        $this->channel = $channel;
        $this->pauseMilliseconds = $pauseMilliseconds;

        parent::__construct($value);
    }
}
