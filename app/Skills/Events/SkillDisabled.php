<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Skills\Concerns\ChangesSkillList;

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
