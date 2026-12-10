<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models;

use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Records\Concerns\CountsPivotLoads;
use App\Deprecated\Records\Concerns\RaisesEvents;
use App\Deprecated\Records\Events\AssignmentsEnded;
use App\Deprecated\Records\Models\Support\SignedInScope;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdList;
use App\Deprecated\Support\IdListPage;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * @property string $id
 * @property string $record_type
 * @property string $record_id
 * @property string $holder_type
 * @property string $holder_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Assignment $to_assignment
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('assignments')]
final class AssignmentRecord extends MorphPivot implements EventSource, Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use CountsPivotLoads;
    use HasUlidKey;
    use Linkable;
    use OrdersById;
    use RaisesEvents;

    /**
     * A pivot opens every attribute by default; this one stays closed, as every model writes its columns as properties.
     *
     * @var list<string>
     */
    protected $guarded = ['*'];

    protected static function booted(): void
    {
        self::addGlobalScope(
            new SignedInScope(
                static fn (): CurrentActor => Container::getInstance()->make(CurrentActor::class),
                static fn (): ActorVisibility => Container::getInstance()->make(ActorVisibility::class),
            ),
        );
    }

    // ----------[ Constructors ]----------

    public static function create(RecordIdentity $record, AssigneeIdentity $holder): self
    {
        $assignmentRecord = new self();
        $assignmentRecord->record_type = $record->type;
        $assignmentRecord->record_id = $record->id;
        $assignmentRecord->holder_type = $holder->type;
        $assignmentRecord->holder_id = $holder->id;
        $assignmentRecord->save();

        return $assignmentRecord;
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the assignment: its row goes, and the record is free for its next holder.
     */
    public function end(): void
    {
        $this->deleteAndAssert();
        $this->raise(new AssignmentsEnded([$this->id]));
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<Assignment, never>
     */
    protected function toAssignment(): Attribute
    {
        return Accessor::get(fn () => new Assignment(
            new RecordIdentity($this->record_type, $this->record_id),
            new AssignmentReference($this->id, new AssigneeIdentity($this->holder_type, $this->holder_id)),
        ));
    }

    // ----------[ Scopes ]----------

    /**
     * The record's assignment whoever holds it, for the store that must see the real current holder.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forRecord(Builder $query, RecordIdentity $record): void
    {
        $query->withoutGlobalScope(SignedInScope::class)
            ->where('record_type', $record->type)
            ->where('record_id', $record->id);
    }

    /**
     * The assignments of several records whoever holds them, read in one query.
     *
     * @param  Builder<self>  $query
     * @param  list<RecordIdentity>  $records
     */
    #[Scope]
    protected function forRecords(Builder $query, array $records): void
    {
        $query->withoutGlobalScope(SignedInScope::class)->where(fn (Builder $any) => $any->forAnyRecord($records));
    }

    /**
     * The ids of the records of one type the holder holds, for a domain's trusted count and pick to filter by. It
     * lifts the signed-in limit, since the engine fills assignments with nobody signed in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heldRecordIds(Builder $query, string $type, AssigneeIdentity $holder): void
    {
        $query->withoutGlobalScope(SignedInScope::class)
            ->select('record_id')
            ->where('record_type', $type)
            ->where('holder_type', $holder->type)
            ->where('holder_id', $holder->id);
    }

    /**
     * The assignments of one record type among the given record ids, read by a trusted provider path.
     *
     * @param  Builder<self>  $query
     * @param  Builder<*>  $ids
     */
    #[Scope]
    protected function assignedAmong(Builder $query, string $type, Builder $ids): void
    {
        $query->withoutGlobalScope(SignedInScope::class)
            ->where('record_type', $type)
            ->whereIn('record_id', $ids);
    }

    /**
     * The assignments the assignee holds itself or through a holder it shares work with.
     *
     * @param  Builder<self>  $query
     * @param  array<string, Builder<*>>  $shared
     */
    #[Scope]
    protected function heldOrShared(Builder $query, AssigneeIdentity $holder, array $shared): void
    {
        $query->where(fn (Builder $holders) => $holders->heldOrSharedBy($holder, $shared));
    }

    /**
     * The assignments one assignee holds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heldBy(Builder $query, AssigneeIdentity $holder): void
    {
        $query->where('holder_type', $holder->type)->where('holder_id', $holder->id);
    }

    /**
     * The ids of the records of one type anyone holds, for a domain's trusted pick to leave out. It lifts the
     * signed-in limit, since the engine fills assignments with nobody signed in.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function assignedRecordIds(Builder $query, string $type): void
    {
        $query->withoutGlobalScope(SignedInScope::class)
            ->select('record_id')
            ->where('record_type', $type);
    }

    /**
     * The explicit read of every assignment an actor holds, for Core's retirement of that actor; it lifts the
     * signed-in limit because retirement may run with nobody else to see the rows.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function heldForRetirement(Builder $query, AssigneeIdentity $holder): void
    {
        $query->withoutGlobalScope(SignedInScope::class)
            ->where('holder_type', $holder->type)
            ->where('holder_id', $holder->id);
    }

    /**
     * The rows of the records of one type.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function ofRecordIds(Builder $query, string $type, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->where('record_type', $type)->whereIn('record_id', $flatIds);
    }

    /**
     * One page of the assignments of one record type the assignee holds or shares, by record id after the page's cursor.
     *
     * @param  Builder<self>  $query
     * @param  array<string, Builder<*>>  $shared
     */
    #[Scope, ResolverNarrowing]
    protected function heldOrSharedOnPage(
        Builder $query,
        AssigneeIdentity $holder,
        array $shared,
        string $recordType,
        IdListPage $page,
    ): void {
        $query->heldOrShared($holder, $shared)->withRecordType($recordType)->byRecordId()->limit($page->limit);

        if ($page->afterId !== null) {
            $query->recordAfter($page->afterId);
        }
    }

    /**
     * The assignments of any of the records, oldest first, at most this many.
     *
     * @param  Builder<self>  $query
     * @param  array<string, list<string>>  $idsByType
     */
    #[Scope, ResolverNarrowing]
    protected function ofAnyRecordsOldest(Builder $query, array $idsByType, int $limit): void
    {
        $query->ofAnyRecords($idsByType)->limit($limit)->oldestFirst();
    }

    /**
     * The assignments of any of the records, their ids listed by record type.
     *
     * @param  Builder<self>  $query
     * @param  array<string, list<string>>  $idsByType
     */
    #[Scope]
    protected function ofAnyRecords(Builder $query, array $idsByType): void
    {
        $query->where(fn (Builder $records) => $records->ofAnyRecordIds($idsByType));
    }

    /**
     * The assignments of records whose id comes after the given one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function recordAfter(Builder $query, string $recordId): void
    {
        $query->where('record_id', '>', $recordId);
    }

    /**
     * The assignments by their record id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byRecordId(Builder $query): void
    {
        $query->orderBy('record_id');
    }

    /**
     * The assignments of records of the given type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRecordType(Builder $query, string $recordType): void
    {
        $query->where('record_type', $recordType);
    }

    /**
     * The assignments seen by no signed-in user in particular.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acrossSignIns(Builder $query): void
    {
        $query->withoutGlobalScope(SignedInScope::class);
    }

    /**
     * Only the record of each assignment, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function recordIds(Builder $query): void
    {
        $query->select('record_id');
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<RecordIdentity>  $records
     */
    #[Scope]
    protected function forAnyRecord(Builder $query, array $records): void
    {
        foreach ($records as $record) {
            $query->orWhere(fn (Builder $one) => $one->where('record_type', $record->type)
                ->where('record_id', $record->id));
        }
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, Builder<*>>  $shared
     */
    #[Scope]
    protected function heldOrSharedBy(Builder $query, AssigneeIdentity $holder, array $shared): void
    {
        $query->where(
            fn (Builder $holderQuery) => $holderQuery->where('holder_type', $holder->type)->where('holder_id', $holder->id),
        );

        foreach ($shared as $type => $ids) {
            $query->orWhere(
                fn (Builder $group) => $group->where('holder_type', $type)->whereIn('holder_id', $ids),
            );
        }
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, list<string>>  $byType
     */
    #[Scope]
    protected function ofAnyRecordIds(Builder $query, array $byType): void
    {
        foreach ($byType as $type => $ids) {
            $query->orWhere(
                fn (Builder $ofType) => $ofType->where('record_type', $type)->whereIn('record_id', $ids),
            );
        }
    }
}
