<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\Link;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\Generated\LinkResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Link records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in LinkResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<Link>
 *
 * @method static LinkResolver<Link> & RecordResolver<Link> oneById(string $id)
 * @method static LinkResolver<Option<Link>> & OptionResolver<Link> optionalById(string $id)
 * @method static LinkResolver<Collection<int, Link>> & CollectionResolver<Link> manyById(string ...$ids)
 * @method static LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> between(Model $source, Model $target)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> touchingKey(Model $source, string $targetType, string $targetId)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> touching(Model $record, int $limit)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> fromRecordToType(Model $record, string $type)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> touchingKeyOldest(string $type, string $id, int $limit)
 * @method static ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>> touchingAll(Model $record)
 */
class LinkResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use LinkResolverMakers<T>
     */
    use LinkResolverMakers;

    /**
     * The link between the two models; none before the first.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeBetween(Model $source, Model $target): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->between($source, $target));
    }

    /**
     * The link from the model to this keyed record; none before the first.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeTouchingKey(Model $source, string $targetType, string $targetId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($source)->touchingKey($targetType, $targetId));
    }

    /**
     * The links that touch the record, at most this many.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeTouching(Model $record, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($record)->limit($limit));
    }

    /**
     * The links from the record to records of this type.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeFromRecordToType(Model $record, string $type): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->fromRecordToType($record, $type));
    }

    /**
     * The links touching the record by its key, oldest first, at most this many.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeTouchingKeyOldest(string $type, string $id, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touchingKey($type, $id)->oldestFirst()->limit($limit));
    }

    /**
     * Every link that touches the record.
     *
     * @return ScopedRecords<Link, LinkResolver<Link> & RecordResolver<Link>, LinkResolver<Option<Link>> & OptionResolver<Link>, LinkResolver<Collection<int, Link>> & CollectionResolver<Link>, LinkResolver<LengthAwarePaginator<int, Link>> & PaginatorResolver<Link>>
     */
    protected static function scopeTouchingAll(Model $record): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($record));
    }
}
