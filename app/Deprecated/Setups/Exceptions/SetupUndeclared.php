<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Exceptions;

use RuntimeException;

/**
 * A run names a setup or a step that no setup declares.
 *
 * @deprecated
 */
final class SetupUndeclared extends RuntimeException
{
    public static function setup(string $key): self
    {
        return new self("No setup is declared under {$key}.");
    }

    public static function step(string $setupKey, string $stepKey): self
    {
        return new self("The setup {$setupKey} declares no step {$stepKey}.");
    }
}
