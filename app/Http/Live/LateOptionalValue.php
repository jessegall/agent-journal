<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Inertia\OptionalProp;

/**
 * A live value a page starts without, as what it shows first holds the same: it is read once one of its events came.
 */
final class LateOptionalValue extends OptionalProp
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
