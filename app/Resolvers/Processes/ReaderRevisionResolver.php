<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderRevision;
use App\Support\Resolver\ModelResolver;

/**
 * The ReaderRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderRevision>
 */
class ReaderRevisionResolver extends ModelResolver
{
    /**
     * @return class-string<ReaderRevision>
     */
    public static function modelClass(): string
    {
        return ReaderRevision::class;
    }
}
