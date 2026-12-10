<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Skills\Concerns\ChangesSkillList;
use App\Deprecated\Skills\Events\SkillEvent;

/**
 * A skill was switched off for the whole journal: no agent is given it from now on, though it still shows.
 *
 * @deprecated
 */
final readonly class SkillDisabled implements ClientUpdate, ListSubjectFact, SkillEvent
{
    use ChangesSkillList;

    public function __construct(public string $skillKey) {}
}
