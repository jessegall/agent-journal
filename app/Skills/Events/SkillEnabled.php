<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Skills\Concerns\ChangesSkillList;

/**
 * A switched-off skill was switched on again: the profiles that have it give it to their agents again.
 *
 * @deprecated
 */
final readonly class SkillEnabled implements ClientUpdate, ListSubjectFact, SkillEvent
{
    use ChangesSkillList;

    public function __construct(public string $skillKey) {}
}
