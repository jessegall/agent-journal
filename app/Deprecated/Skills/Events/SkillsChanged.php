<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Skills\Concerns\ChangesSkillList;
use App\Deprecated\Skills\Events\SkillEvent;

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
