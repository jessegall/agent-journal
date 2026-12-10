<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Records;

use App\Deprecated\Records\Models\SettingsRecord;
use App\Deprecated\Support\Resolver\Delegates\CollectionResolver;
use App\Deprecated\Support\Resolver\Delegates\OneResolver;
use App\Deprecated\Support\Resolver\Delegates\OptionResolver;
use App\Deprecated\Support\Resolver\Delegates\PaginatorResolver;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use App\Deprecated\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SettingsRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SettingsRecord>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method SettingsRecordResolver<T> byId(string $id)
 * @method SettingsRecordResolver<T> byIds(list<string> $ids)
 * @method SettingsRecordResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SettingsRecordResolver<T> ignoringMissing()
 * @method SettingsRecordResolver<T> ownedBy(string $owner)
 * @method SettingsRecordResolver<T> ofOwners(list<string> $owners)
 * @method SettingsRecordResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SettingsRecordResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SettingsRecordResolver<T> oldestFirst()
 * @method SettingsRecordResolver<T> newestFirst()
 * @method SettingsRecordResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class SettingsRecordResolver extends ModelResolver
{
    /**
     * @return class-string<SettingsRecord>
     */
    public static function modelClass(): string
    {
        return SettingsRecord::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return SettingsRecordResolver<SettingsRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return SettingsRecordResolver<Option<SettingsRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
