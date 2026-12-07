<?php

declare(strict_types=1);

namespace Domain\Scripts;

use Domain\Scripts\Contracts\SessionScripts;
use Domain\Scripts\Data\CompiledScript;

/** Supplies an empty script when the session has no configured source. */
final readonly class EmptySessionScripts implements SessionScripts
{
    public function compiledFor(string $sessionId): CompiledScript
    {
        return CompiledScript::none();
    }
}
