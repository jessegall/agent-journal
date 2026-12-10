<?php

declare(strict_types=1);

namespace App\Deprecated\Search\Exceptions;

use LogicException;

/**
 * A provider answered with a batch that breaks the batch rules: too many hits, hits out of order or repeated, hits on
 * an outcome that carries none, or refreshed matches nobody asked for.
 *
 * @deprecated
 */
final class SearchBatchInvalid extends LogicException
{
    public static function moreWithoutHits(): self
    {
        return new self('A batch that promises more hits after these certifies at least one hit.');
    }

    public static function notRequested(string $identity): self
    {
        return new self("A refreshed batch answered {$identity}, which was not asked for.");
    }
}
