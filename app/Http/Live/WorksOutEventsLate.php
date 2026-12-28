<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\Option;
use Closure;
use Illuminate\Broadcasting\PrivateChannel;
use Override;

/**
 * A live value whose events are worked out only when it is sent, as that reads the database.
 */
trait WorksOutEventsLate
{
    /**
     * The names of the events after which it is read again.
     *
     * @var list<string>
     */
    private array $eventNames;

    /**
     * @var Closure(): list<string>
     */
    private readonly Closure $events;

    private readonly PrivateChannel $channel;

    /**
     * The least time between two reloads.
     *
     * @var Option<int>
     */
    private readonly Option $pauseMilliseconds;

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
