<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\SettingsRecord;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SettingsRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SettingsRecord>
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
     * The SettingsRecord of the id; a missing one is refused by name.
     *
     * @return SettingsRecordResolver<SettingsRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SettingsRecord of the id, or none.
     *
     * @return SettingsRecordResolver<Option<SettingsRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SettingsRecord of the ids, in key order; a missing one is refused by name.
     *
     * @return SettingsRecordResolver<Collection<int, SettingsRecord>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The owner's record, read for the runtime of the whole installation and not for any one actor; none while the owner has never stored an override.
     *
     * @return ScopedRecordSelection<SettingsRecord>
     */
    public static function sharedRuntimeForOwner(string $owner): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ownedBy($owner));
    }

    /**
     * Whether the settings table exists yet, which it does not while a fresh journal still migrates.
     *
     * @return SettingsRecordResolver<bool>
     */
    public static function isStorageReady(): self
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
    public static function sharedRuntimeForOwners(array $owners): self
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
    public static function forOwner(string $owner): self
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
