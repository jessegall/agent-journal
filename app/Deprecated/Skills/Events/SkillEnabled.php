<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Skills\Concerns\ChangesSkillList;
use App\Deprecated\Skills\Events\SkillEvent;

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
