<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of AssignmentRecordResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AssignmentRecordResolverScopes
{
    /**
     * Reads record (RecordIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_RECORD = self::scopeForRecord(...);

    /**
     * Reads records (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_RECORDS = self::scopeForRecords(...);

    /**
     * Reads type (string) and holder (AssigneeIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_RECORD_IDS = self::scopeHeldRecordIds(...);

    /**
     * Reads type (string) and ids (Builder) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ASSIGNED_AMONG = self::scopeAssignedAmong(...);

    /**
     * Reads holder (AssigneeIdentity) and shared (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_OR_SHARED = self::scopeHeldOrShared(...);

    /**
     * Reads holder (AssigneeIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_BY = self::scopeHeldBy(...);

    /**
     * Reads type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ASSIGNED_RECORD_IDS = self::scopeAssignedRecordIds(...);

    /**
     * Reads holder (AssigneeIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_FOR_RETIREMENT = self::scopeHeldForRetirement(...);

    /**
     * Reads type (string) and ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_RECORD_IDS = self::scopeOfRecordIds(...);

    /**
     * Reads holder (AssigneeIdentity), shared (array), recordType (string) and page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_OR_SHARED_ON_PAGE = self::scopeHeldOrSharedOnPage(...);

    /**
     * Reads idsByType (array) and limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ANY_RECORDS_OLDEST = self::scopeOfAnyRecordsOldest(...);

    /**
     * Reads idsByType (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ANY_RECORDS = self::scopeOfAnyRecords(...);

    /**
     * Reads recordId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure RECORD_AFTER = self::scopeRecordAfter(...);

    public const Closure BY_RECORD_ID = self::scopeByRecordId(...);

    /**
     * Reads recordType (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_RECORD_TYPE = self::scopeWithRecordType(...);

    public const Closure ACROSS_SIGN_INS = self::scopeAcrossSignIns(...);

    public const Closure RECORD_IDS = self::scopeRecordIds(...);

    /**
     * Reads records (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_ANY_RECORD = self::scopeForAnyRecord(...);

    /**
     * Reads holder (AssigneeIdentity) and shared (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HELD_OR_SHARED_BY = self::scopeHeldOrSharedBy(...);

    /**
     * Reads byType (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ANY_RECORD_IDS = self::scopeOfAnyRecordIds(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForRecord(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->forRecord($record), $input->record);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forRecords($records), $input->records);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldRecordIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, AssigneeIdentity $holder) => $query->heldRecordIds($type, $holder), $input->type, $input->holder);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAssignedAmong(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, Builder $ids) => $query->assignedAmong($type, $ids), $input->type, $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldOrShared(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrShared($holder, $shared), $input->holder, $input->shared);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldBy($holder), $input->holder);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAssignedRecordIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->assignedRecordIds($type), $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldForRetirement(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldForRetirement($holder), $input->holder);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRecordIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, array|string ...$ids) => $query->ofRecordIds($type, $ids), $input->type, $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldOrSharedOnPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page) => $query->heldOrSharedOnPage($holder, $shared, $recordType, $page), $input->holder, $input->shared, $input->recordType, $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAnyRecordsOldest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $idsByType, int $limit) => $query->ofAnyRecordsOldest($idsByType, $limit), $input->idsByType, $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAnyRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $idsByType) => $query->ofAnyRecords($idsByType), $input->idsByType);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRecordAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordId) => $query->recordAfter($recordId), $input->recordId);
    }

    public static function scopeByRecordId(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byRecordId());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithRecordType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->withRecordType($recordType), $input->recordType);
    }

    public static function scopeAcrossSignIns(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSignIns());
    }

    public static function scopeRecordIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->recordIds());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForAnyRecord(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forAnyRecord($records), $input->records);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHeldOrSharedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrSharedBy($holder, $shared), $input->holder, $input->shared);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAnyRecordIds(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $byType) => $query->ofAnyRecordIds($byType), $input->byType);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public function forRecord(RecordIdentity $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $record) => $query->forRecord($record), $record));
    }

    public function forRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forRecords($records), $records));
    }

    public function heldRecordIds(string $type, AssigneeIdentity $holder): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, AssigneeIdentity $holder) => $query->heldRecordIds($type, $holder), $type, $holder));
    }

    public function assignedAmong(string $type, Builder $ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, Builder $ids) => $query->assignedAmong($type, $ids), $type, $ids));
    }

    public function heldOrShared(AssigneeIdentity $holder, array $shared): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrShared($holder, $shared), $holder, $shared));
    }

    public function heldBy(AssigneeIdentity $holder): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldBy($holder), $holder));
    }

    public function assignedRecordIds(string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->assignedRecordIds($type), $type));
    }

    public function heldForRetirement(AssigneeIdentity $holder): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder) => $query->heldForRetirement($holder), $holder));
    }

    public function ofRecordIds(string $type, array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, array|string ...$ids) => $query->ofRecordIds($type, $ids), $type, $ids));
    }

    public function heldOrSharedOnPage(AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared, string $recordType, IdListPage $page) => $query->heldOrSharedOnPage($holder, $shared, $recordType, $page), $holder, $shared, $recordType, $page));
    }

    public function ofAnyRecordsOldest(array $idsByType, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $idsByType, int $limit) => $query->ofAnyRecordsOldest($idsByType, $limit), $idsByType, $limit));
    }

    public function ofAnyRecords(array $idsByType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $idsByType) => $query->ofAnyRecords($idsByType), $idsByType));
    }

    public function recordAfter(string $recordId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $recordId) => $query->recordAfter($recordId), $recordId));
    }

    public function byRecordId(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byRecordId()));
    }

    public function withRecordType(string $recordType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $recordType) => $query->withRecordType($recordType), $recordType));
    }

    public function acrossSignIns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossSignIns()));
    }

    public function recordIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->recordIds()));
    }

    public function forAnyRecord(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->forAnyRecord($records), $records));
    }

    public function heldOrSharedBy(AssigneeIdentity $holder, array $shared): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, AssigneeIdentity $holder, array $shared) => $query->heldOrSharedBy($holder, $shared), $holder, $shared));
    }

    public function ofAnyRecordIds(array $byType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $byType) => $query->ofAnyRecordIds($byType), $byType));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }
}
