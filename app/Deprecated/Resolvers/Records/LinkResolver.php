<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Models\Link;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Link records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Link>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method LinkResolver<T> byId(string $id)
 * @method LinkResolver<T> byIds(list<string> $ids)
 * @method LinkResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method LinkResolver<T> ignoringMissing()
 * @method LinkResolver<T> shownFor(Model $record)
 * @method LinkResolver<T> fromRecordToType(Model $record, string $type)
 * @method LinkResolver<T> between(Model $first, Model $second)
 * @method LinkResolver<T> betweenKeys(RecordIdentity $first, RecordIdentity $second)
 * @method LinkResolver<T> betweenRecords(array<string, Model> $records)
 * @method LinkResolver<T> touchingRecords(array<string, Model> $records)
 * @method LinkResolver<T> oldestFirst()
 * @method LinkResolver<T> newestFirst()
 * @method LinkResolver<T> acrossProjects()
 * @method LinkResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class LinkResolver extends ModelResolver
{
    /**
     * @return class-string<Link>
     */
    public static function modelClass(): string
    {
        return Link::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return LinkResolver<Link>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return LinkResolver<Option<Link>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return LinkResolver<Collection<int, Link>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return LinkResolver<LengthAwarePaginator<int, Link>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }

    /**
     * The links touching the record by its key, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    public static function touchingKeyOldest(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->touchingKey($type, $id)
            ->oldestFirst()
            ->limit($limit));
    }
}
