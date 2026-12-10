<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use LogicException;

/**
 * A receipt was about to be published from an assessment that is not valid, or whose run no longer holds.
 *
 * @deprecated
 */
final class EvidenceRefused extends LogicException
{
    public static function notValid(string $resultId): self
    {
        return new self("Assessment {$resultId} is not valid evidence, so it gets no result receipt.");
    }
}
