<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Contracts\ScriptRevisionStatus;

/** A script source without revision retirement keeps its rehearsals. 
 * @deprecated
 */
final readonly class UnretiredScriptStatus implements ScriptRevisionStatus
{
    public function isRetired(string $key, int $revision): bool
    {
        return false;
    }
}
