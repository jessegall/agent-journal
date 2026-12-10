<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use LogicException;

/**
 * A prompt was sent to a program in a terminal while the program was still working on an earlier one.
 */
final class PromptRefused extends LogicException
{
    /**
     * Refuses because typing the prompt would go over the program's work.
     */
    public static function whileBusy(string $run): self
    {
        return new self("{$run} is still working on a prompt: wait for its turn to end before sending another.");
    }
}
