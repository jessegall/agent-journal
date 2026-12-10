<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Records\Concerns\SettingsRecordResolverIdeSupport;
use App\Resolvers\Records\Scopes\SettingsRecordResolverScopes;
use App\Support\Resolver\ModelResolver;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Carbon\CarbonImmutable;

/**
 * The SettingsRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SettingsRecord>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static SettingsRecordResolver<SettingsRecord> one(string $id)
 * @method static SettingsRecordResolver<Option<SettingsRecord>> option(string $id)
 * @method static SettingsRecordResolver<Collection<int, SettingsRecord>> collection(string|iterable ...$ids)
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
}
