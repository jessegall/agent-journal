<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Data\JournalDto;
use Inertia\LiveProp;

/**
 * What an action of a page changed: the event groups it raised, by the names the live props listen for.
 */
final class ActionChanges extends JournalDto
{
    /**
     * @param  list<string>  $groups
     */
    public function __construct(public readonly array $groups) {}

    /**
     * Whether the action changed something the prop is read again for. One with no events now may have lost them by the
     * action, such as the list whose last record it took away.
     */
    public function reach(LiveProp $prop): bool
    {
        if (! $prop->isLive()) {
            return true;
        }

        $listened = array_merge(...array_column($prop->liveListeners(), 'events'));
        $names = array_map(static fn (string $event): string => ltrim($event, '.'), $listened);

        return array_intersect($names, $this->groups) !== [];
    }
}
