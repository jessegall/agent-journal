<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Exceptions;

use LogicException;

/**
 * @deprecated
 */
final class FrameBaselineMissing extends LogicException
{
    public static function forFrame(string $frameId): self
    {
        return new self("The frame {$frameId} has no settled tick in this engine process.");
    }
}
