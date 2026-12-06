<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\Link;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 *
 * @method LinkResolver one(string $id)
 * @method LinkResolver option(string $id)
 * @method LinkResolver collection(string ...$ids)
 * @method LinkResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection between(Model $source, Model $target)
 * @method ScopedRecordSelection touchingKey(Model $source, string $targetType, string $targetId)
 * @method ScopedRecordSelection touching(Model $record, int $limit)
 * @method ScopedRecordSelection fromRecordToType(Model $record, string $type)
 * @method ScopedRecordSelection touchingKeyOldest(string $type, string $id, int $limit)
 * @method ScopedRecordSelection touchingAll(Model $record)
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
     * The link between the two models; none before the first.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeBetween(Model $source, Model $target): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->between($source, $target));
    }

    /**
     * The link from the model to this keyed record; none before the first.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeTouchingKey(Model $source, string $targetType, string $targetId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($source)->touchingKey($targetType, $targetId));
    }

    /**
     * The links that touch the record, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeTouching(Model $record, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($record)->limit($limit));
    }

    /**
     * The links from the record to records of this type.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeFromRecordToType(Model $record, string $type): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->fromRecordToType($record, $type));
    }

    /**
     * The links touching the record by its key, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeTouchingKeyOldest(string $type, string $id, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touchingKey($type, $id)->oldestFirst()->limit($limit));
    }

    /**
     * Every link that touches the record.
     *
     * @return ScopedRecordSelection<Link>
     */
    protected static function scopeTouchingAll(Model $record): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->touching($record));
    }
}
