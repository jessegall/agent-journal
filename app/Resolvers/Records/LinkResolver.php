<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\Link;
use App\Resolvers\Records\Concerns\LinkResolverIdeSupport;
use App\Resolvers\Records\Scopes\LinkResolverScopes;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Illuminate\Database\Eloquent\Model;
use App\Support\Data\RecordIdentity;

/**
 * The Link records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Link>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static LinkResolver<Link> one(string $id)
 * @method static LinkResolver<Option<Link>> option(string $id)
 * @method static LinkResolver<Collection<int, Link>> collection(string|iterable ...$ids)
 * @method LinkResolver<T> byId(string $id)
 * @method LinkResolver<T> byIds(list<string> $ids)
 * @method LinkResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method LinkResolver<T> ignoringMissing()
 * @method LinkResolver<T> shownFor(Model $record)
 * @method LinkResolver<T> fromRecordToType(Model $record, string $type)
 * @method LinkResolver<T> between(Model $first, Model $second)
 * @method LinkResolver<T> betweenKeys(RecordIdentity $first, RecordIdentity $second)
 * @method LinkResolver<T> betweenRecords(array $records)
 * @method LinkResolver<T> touchingRecords(array $records)
 * @method LinkResolver<T> oldestFirst()
 * @method LinkResolver<T> newestFirst()
 * @method LinkResolver<T> acrossProjects()
 * @method LinkResolver<T> ofProject(string $projectId)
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
