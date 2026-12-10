<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An address of the share app that names nothing it serves: the share app answers it with its fixed not-found page.
 *
 * @deprecated
 */
final class SharedAddressMissing extends NotFoundHttpException
{
    public static function asset(string $file): self
    {
        return new self("The sharing build lists no file {$file}.");
    }

    public static function challenge(): self
    {
        return new self('No probe challenge was issued under that value, or it was already used.');
    }
}
