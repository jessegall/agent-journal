<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A guided draft was asked for a noun that has no registered producer.
 *
 * @deprecated
 */
final class DraftBuilderMissing extends NotFoundHttpException
{
    public static function forNoun(string $noun): self
    {
        return new self("No draft producer is registered for {$noun}.");
    }
}
