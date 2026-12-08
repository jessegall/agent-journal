<?php

declare(strict_types=1);

namespace App\Resolvers\Shell;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Shell\Scopes\ShellRequestResolverScopes;
use App\Shell\Models\ShellRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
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
 */
class ShellRequestResolver extends ModelResolver
{
    use ShellRequestResolverScopes;

    /**
     * @return class-string<ShellRequest>
     */
    public static function modelClass(): string
    {
        return ShellRequest::class;
    }

    /**
     * The ShellRequest of the id; a missing one is refused by name.
     *
     * @return ShellRequestResolver<ShellRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellRequest of the id, or none.
     *
     * @return ShellRequestResolver<Option<ShellRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellRequest of the ids, in key order; a missing one is refused by name.
     *
     * @return ShellRequestResolver<Collection<int, ShellRequest>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The caller's open request of the operation, such as the one a run without a reader opened, if there is one.
     *
     * @return ScopedRecordSelection<ShellRequest>
     */
    public static function openForOperation(string $operation): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withOperation($operation)->stillOpen()->newestFirst());
    }
}
