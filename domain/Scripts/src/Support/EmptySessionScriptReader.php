<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Contracts\SessionScriptReader;
use Domain\Scripts\Data\CompiledScript;

/** Supplies an empty script when the session has no configured source. 
 * @deprecated
 */
final readonly class EmptySessionScriptReader implements SessionScriptReader
{
    public function compiledFor(string $sessionId): CompiledScript
    {
        return CompiledScript::none();
    }
}
