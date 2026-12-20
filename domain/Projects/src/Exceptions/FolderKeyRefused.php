<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;

/**
 * A machine sent a key no linked folder has.
 */
final class FolderKeyRefused extends UnauthorizedHttpException
{
    /**
     * The key opens no folder.
     */
    public static function unknown(): self
    {
        return new self('Bearer');
    }
}
