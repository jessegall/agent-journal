<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of AssignmentRecordResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AssignmentRecordResolverScopes
{
    public const Closure FOR_RECORD = self::scopeForRecord(...);

    public const Closure FOR_RECORDS = self::scopeForRecords(...);

    public const Closure HELD_RECORD_IDS = self::scopeHeldRecordIds(...);

    public const Closure ASSIGNED_AMONG = self::scopeAssignedAmong(...);

    public const Closure HELD_OR_SHARED = self::scopeHeldOrShared(...);

    public const Closure HELD_BY = self::scopeHeldBy(...);

    public const Closure ASSIGNED_RECORD_IDS = self::scopeAssignedRecordIds(...);

    public const Closure HELD_FOR_RETIREMENT = self::scopeHeldForRetirement(...);

    public const Closure OF_RECORD_IDS = self::scopeOfRecordIds(...);

    public const Closure OF_ANY_RECORDS = self::scopeOfAnyRecords(...);

    public const Closure RECORD_AFTER = self::scopeRecordAfter(...);

    public const Closure BY_RECORD_ID = self::scopeByRecordId(...);

    public const Closure WITH_RECORD_TYPE = self::scopeWithRecordType(...);

    public const Closure ACROSS_SIGN_INS = self::scopeAcrossSignIns(...);

    public const Closure RECORD_IDS = self::scopeRecordIds(...);

    public const Closure FOR_ANY_RECORD = self::scopeForAnyRecord(...);

    public const Closure HELD_OR_SHARED_BY = self::scopeHeldOrSharedBy(...);

    public const Closure OF_ANY_RECORD_IDS = self::scopeOfAnyRecordIds(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForRecord(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->forRecord($record), $input->record);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forRecords($records), $input->records);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldRecordIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, AssigneeIdentity $holder) => $query->heldRecordIds($type, $holder), $input->type, $input->holder);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAssignedAmong(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, Builder $ids) => $query->assignedAmong($type, $ids), $input->type, $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldOrShared(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrShared($holder, $shared), $input->holder, $input->shared);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldBy($holder), $input->holder);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAssignedRecordIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->assignedRecordIds($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldForRetirement(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldForRetirement($holder), $input->holder);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRecordIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, array $ids) => $query->ofRecordIds($type, $ids), $input->type, $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAnyRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $idsByType) => $query->ofAnyRecords($idsByType), $input->idsByType);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRecordAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordId) => $query->recordAfter($recordId), $input->recordId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByRecordId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byRecordId());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithRecordType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->withRecordType($recordType), $input->recordType);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossSignIns(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSignIns());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeRecordIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->recordIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForAnyRecord(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forAnyRecord($records), $input->records);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHeldOrSharedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrSharedBy($holder, $shared), $input->holder, $input->shared);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAnyRecordIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $byType) => $query->ofAnyRecordIds($byType), $input->byType);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }
}
