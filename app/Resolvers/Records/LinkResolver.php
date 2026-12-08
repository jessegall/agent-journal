<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\Link;
use App\Resolvers\Records\Scopes\LinkResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Link records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Link>
 */
class LinkResolver extends ModelResolver
{
    use LinkResolverScopes;

    /**
     * @return class-string<Link>
     */
    public static function modelClass(): string
    {
        return Link::class;
    }

    /**
     * The Link of the id; a missing one is refused by name.
     *
     * @return LinkResolver<Link>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Link of the id, or none.
     *
     * @return LinkResolver<Option<Link>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Link of the ids, in key order; a missing one is refused by name.
     *
     * @return LinkResolver<Collection<int, Link>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The link between the two models; none before the first.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function between(Model $source, Model $target): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->between($source, $target));
    }

    /**
     * The link from the model to this keyed record; none before the first.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function touchingKey(Model $source, string $targetType, string $targetId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($source)->touchingKey($targetType, $targetId));
    }

    /**
     * The links that touch the record, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function touching(Model $record, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($record)->limit($limit));
    }

    /**
     * The links from the record to records of this type.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function fromRecordToType(Model $record, string $type): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->fromRecordToType($record, $type));
    }

    /**
     * The links touching the record by its key, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function touchingKeyOldest(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touchingKey($type, $id)->oldestFirst()->limit($limit));
    }
}
