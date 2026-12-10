<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Data\CompiledScript;

/** Reads the compiled script for a session, if its start supplied one. 
 * @deprecated
 */
interface SessionScriptReader
{
    /** The compiled script pinned to the given session. */
    public function compiledFor(string $sessionId): CompiledScript;
}
