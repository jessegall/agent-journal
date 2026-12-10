<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Exceptions;

use App\Deprecated\States\Data\StackTarget;
use RuntimeException;

/**
 * @deprecated
 */
final class EngineAccessRefused extends RuntimeException
{
    public static function ungranted(): self
    {
        return new self('The engine acts without a frame or maintenance grant, so it may do nothing.');
    }

    public static function forTarget(StackTarget $target, string $grant): self
    {
        return new self("The engine may not act on {$target->description()}: it holds {$grant}.");
    }

    public static function forCleanup(string $capability, string $grant): self
    {
        return new self("The engine may not use the maintenance capability {$capability}: it holds {$grant}.");
    }
}
