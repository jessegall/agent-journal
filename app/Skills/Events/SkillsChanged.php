<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Skills\Concerns\ChangesSkillList;

/**
 * A stored skill gained a revision or was retired. Raised after the transaction committed, so a refresh reads the new
 * state; a replayed request raises none.
 *
 * @deprecated
 */
final readonly class SkillsChanged implements ClientUpdate, ListSubjectFact, SkillEvent
{
    use ChangesSkillList;

    public function __construct(
        public string $skillId,
        public int $revision,
    ) {}
}
