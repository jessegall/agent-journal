<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/** Reports when a fixed script revision can no longer be rehearsed. 
 * @deprecated
 */
interface ScriptRevisionStatus
{
    /** Whether the script revision has been retired. */
    public function isRetired(string $key, int $revision): bool;
}
