<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use LogicException;

/**
 * A run in a terminal was started without the token its hook calls are recorded under.
 */
final class HookTokenMissing extends LogicException
{
    /**
     * Refuses because the run could never see its program's hook calls.
     */
    public static function in(string $run): self
    {
        return new self("{$run} was started without a hook token, so it cannot see the calls its program makes.");
    }
}
