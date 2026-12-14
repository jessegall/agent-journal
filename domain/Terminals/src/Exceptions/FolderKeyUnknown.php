<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * Thrown when a journal command's request carries a key no linked folder holds.
 */
final class FolderKeyUnknown extends UnauthorizedHttpException
{
    /**
     * The refusal of a request whose key no linked folder holds.
     */
    public static function refused(): self
    {
        return new self('Bearer');
    }
}
