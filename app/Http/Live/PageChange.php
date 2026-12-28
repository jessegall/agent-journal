<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Data\JournalDto;
use Inertia\LiveProp;
use Inertia\OnceProp;

/**
 * What an action of a page changed: the event groups it raised, by the names the live props listen for.
 */
final class PageChange extends JournalDto
{
    /**
     * @param  list<string>  $groups
     */
    public function __construct(public readonly array $groups) {}

    /**
     * Whether the action changed something the value is read again for. One with no events now may have lost them by
     * the action, such as the list whose last record it took away.
     */
    public function reach(LiveProp|OnceProp $value): bool
    {
        if (! $value->isLive()) {
            return true;
        }

        $listened = array_merge(...array_column($value->liveListeners(), 'events'));
        $names = array_map(ltrim(?, '.'), $listened);

        return array_intersect($names, $this->groups) !== [];
    }
}
