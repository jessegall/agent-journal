<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ReaderRevision;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ReaderRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ReaderRevision>
 *
 * @method ReaderRevisionResolver<ReaderRevision> one(string $id)
 * @method ReaderRevisionResolver<Option<ReaderRevision>> option(string $id)
 * @method ReaderRevisionResolver collection(string ...$ids)
 * @method ReaderRevisionResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method ReaderRevisionResolver<Collection<int, ReaderRevision>> collection(string ...$ids)
 * @phpstan-method ReaderRevisionResolver<LengthAwarePaginator<int, ReaderRevision>> paginator(RecordPage $page, string ...$ids)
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
