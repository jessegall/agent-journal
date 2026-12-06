<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Actors\ActorReference;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method ShellRequestResolver one(string $id)
 * @method ShellRequestResolver option(string $id)
 * @method ShellRequestResolver collection(string ...$ids)
 * @method ShellRequestResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection withIdAndProject(string $id)
 * @method ScopedRecordSelection openForOperation(string $operation)
 * @method ScopedRecordSelection openFor(ActorReference $actor, string $operation, string $bindingDigest)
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
     * The ShellRequest records named forChange.
     *
     * @return ScopedRecordSelection<ShellRequest>
     */
    protected static function scopeWithIdAndProject(string $id): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->with('project')->whereKey($id));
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

    /**
     * The actor's request for this operation and binding that is still open.
     *
     * @return ScopedRecordSelection<ShellRequest>
     */
    protected static function scopeOpenFor(
        ActorReference $actor,
        string $operation,
        string $bindingDigest,
    ): ScopedRecordSelection {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->byActor($actor)
            ->forOperation($operation, $bindingDigest)
            ->stillOpen());
    }
}
