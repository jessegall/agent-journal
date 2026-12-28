<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Inertia\LiveProp;
use Override;

/**
 * A live prop whose events depend on what it shows, such as those of the records that are docked: they are worked out
 * only when the prop is sent, so a reload of another prop never reads them. With no events it is read with the page alone.
 */
final class LateLiveValue extends LiveProp
{
    /**
     * The names of the events after which it is read again.
     *
     * @var list<string>
     */
    private array $eventNames;

    /**
     * @param  Closure  $value
     * @param  Closure(): list<string>  $events
     * @param  PrivateChannel  $channel
     * @param  Option<int>  $pauseMilliseconds  the least time between two reloads
     */
    public function __construct(
        Closure $value,
        private readonly Closure $events,
        private readonly PrivateChannel $channel,
        private readonly Option $pauseMilliseconds = new None(),
    ) {
        parent::__construct($value);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isLive(): bool
    {
        return $this->eventNames() !== [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function liveListeners(): array
    {
        $this->liveDeclarations = [];

        $this->live($this->eventNames(), $this->channel, $this->pauseMilliseconds->getOrElse(null));

        return parent::liveListeners();
    }

    /**
     * The names of the events, worked out once.
     *
     * @return list<string>
     */
    private function eventNames(): array
    {
        return $this->eventNames ??= ($this->events)();
    }
}
