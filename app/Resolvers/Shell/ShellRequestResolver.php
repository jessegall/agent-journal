<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ShellRequest records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ShellRequest>
 *
 * @method ShellRequestResolver<ShellRequest> one(string $id)
 * @method ShellRequestResolver<Option<ShellRequest>> option(string $id)
 * @method ShellRequestResolver collection(string ...$ids)
 * @method ShellRequestResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection openForOperation(string $operation)
 *
 * @phpstan-method ShellRequestResolver<Collection<int, ShellRequest>> collection(string ...$ids)
 * @phpstan-method ShellRequestResolver<LengthAwarePaginator<int, ShellRequest>> paginator(RecordPage $page, string ...$ids)
 */
class ShellRequestResolver extends ModelResolver
{
    /**
     * @return class-string<ShellRequest>
     */
    public static function modelClass(): string
    {
        return ShellRequest::class;
    }

    /**
     * The caller's open request of the operation, such as the one a run without a reader opened, if there is one.
     *
     * @return ScopedRecordSelection<ShellRequest>
     */
    protected static function scopeOpenForOperation(string $operation): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOperation($operation)->stillOpen()->newestFirst());
    }
}
