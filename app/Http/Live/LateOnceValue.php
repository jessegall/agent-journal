<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Inertia\OnceProp;

/**
 * A value sent once to each browser, which keeps it from page to page and reads it again only after its events. Those are
 * worked out when the value is sent.
 */
final class LateOnceValue extends OnceProp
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
