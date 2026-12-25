<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Thrown when a terminal starts again with a code that is not that of its chat, ran out or was used.
 */
final class RestartRefused extends AccessDeniedHttpException
{
    /**
     * The refusal of a terminal with the wrong code.
     */
    public static function wrongCode(): self
    {
        return new self(__('terminals.continuation.not_allowed'));
    }
}
