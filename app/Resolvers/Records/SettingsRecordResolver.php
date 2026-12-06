<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Records\Generated\SettingsRecordResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SettingsRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in SettingsRecordResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<SettingsRecord>
 *
 * @method static ScopedRecords<SettingsRecord, SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>, SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>, SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>, SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>> sharedRuntimeForOwner(string $owner)
 */
class SettingsRecordResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use SettingsRecordResolverMakers<T>
     */
    use SettingsRecordResolverMakers;

    /**
     * The owner's record, read for the runtime of the whole installation and not for any one actor; none while the owner has never stored an override.
     *
     * @return ScopedRecords<SettingsRecord, SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>, SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>, SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>, SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>>
     */
    protected static function scopeSharedRuntimeForOwner(string $owner): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner));
    }
}
