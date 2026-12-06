<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\SettingsRecord;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\Generated\SettingsRecordResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Table;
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
 * @implements SubjectResolver<SettingsRecord>
 *
 * @method static SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord> oneById(string $id)
 * @method static SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord> optionalById(string $id)
 * @method static SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord> manyById(string ...$ids)
 * @method static SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<SettingsRecord, SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>, SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>, SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>, SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>> sharedRuntimeForOwner(string $owner)
 * @method static SettingsRecordResolver<bool> isStorageReady()
 * @method static SettingsRecordResolver<array<string, SettingsRecord>> sharedRuntimeForOwners(list<string> $owners)
 * @method static SettingsRecordResolver<SettingsRecord> forOwner(string $owner)
 */
class SettingsRecordResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use SettingsRecordResolverMakers<T>
     */
    use SettingsRecordResolverMakers;

    /**
     * The owner's record, read for the runtime of the whole installation and not for any one actor; none while the owner has never stored an override.
     *
     * @return ScopedRecordSelection<SettingsRecord, SettingsRecordResolver<SettingsRecord> & RecordResolver<SettingsRecord>, SettingsRecordResolver<Option<SettingsRecord>> & OptionResolver<SettingsRecord>, SettingsRecordResolver<Collection<int, SettingsRecord>> & CollectionResolver<SettingsRecord>, SettingsRecordResolver<LengthAwarePaginator<int, SettingsRecord>> & PaginatorResolver<SettingsRecord>>
     */
    protected static function scopeSharedRuntimeForOwner(string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner));
    }

    /**
     * Whether the settings table exists yet, which it does not while a fresh journal still migrates.
     *
     * @return SettingsRecordResolver<bool>
     */
    protected static function scopeIsStorageReady(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsStorageReady($query));
    }

    /**
     * @param  JournalBuilder<SettingsRecord>  $query
     */
    private static function readIsStorageReady(JournalBuilder $query): bool
    {
        $model = $query->getModel();

        return $model->getConnection()->getSchemaBuilder()->hasTable($model->getTable());
    }

    /**
     * The records of the owners that stored an override, by owner, read at once for the whole installation.
     *
     * @param  list<string>  $owners
     * @return SettingsRecordResolver<array<string, SettingsRecord>>
     */
    protected static function scopeSharedRuntimeForOwners(array $owners): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readSharedRuntimeForOwners($query, $owners));
    }

    /**
     * @param  JournalBuilder<SettingsRecord>  $query
     * @param  list<string>  $owners
     * @return array<string, SettingsRecord>
     */
    private static function readSharedRuntimeForOwners(JournalBuilder $query, array $owners): array
    {
        return $query->ofOwners($owners)->limit(count($owners))->get()->keyBy('owner')->all();
    }

    /**
     * The owner's record, locked until the transaction ends; insertIfAbsent runs first, so the record exists.
     *
     * @return SettingsRecordResolver<SettingsRecord>
     */
    protected static function scopeForOwner(string $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForOwner($query, $owner));
    }

    /**
     * @param  JournalBuilder<SettingsRecord>  $query
     */
    private static function readForOwner(JournalBuilder $query, string $owner): SettingsRecord
    {
        return $query->ownedBy($owner)->firstOrFail();
    }
}
