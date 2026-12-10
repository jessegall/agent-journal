<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A reader's record that does not exist or that the signed-in user may not see; both answer alike, as a refused
 * result with no title or detail, so nobody learns which of the two it was.
 *
 * @deprecated
 */
final class PrivateRecordMissing extends RuntimeException
{
    public static function forReader(Throwable|null $cause = null): self
    {
        return new self('This item is unavailable.', previous: $cause);
    }
}
