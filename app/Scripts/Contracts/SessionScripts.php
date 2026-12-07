<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Scripts\Data\CompiledScript;

/** Reads the compiled script for a session, if its start supplied one. */
interface SessionScripts
{
    public function compiledFor(string $sessionId): CompiledScript;
}
