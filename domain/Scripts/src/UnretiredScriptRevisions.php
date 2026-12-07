<?php

declare(strict_types=1);

namespace Domain\Scripts;

use Domain\Scripts\Contracts\ScriptRevisionStatus;

/** A script source without revision retirement keeps its rehearsals. */
final readonly class UnretiredScriptRevisions implements ScriptRevisionStatus
{
    public function isRetired(string $key, int $revision): bool
    {
        return false;
    }
}
