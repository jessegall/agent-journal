<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\Enums\EntryStatus;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\Models\Concerns\Api\RoutineEntryRelationApi;
use App\Bus\Routines\RequestDescription;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\UndoSelection;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasUlidKey;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $workflow_id
 * @property string $stream
 * @property int $position
 * @property string $request_type
 * @property int $request_version
 * @property array<array-key, mixed> $input
 * @property EntryStatus $status
 * @property OutcomeTag|null $outcome_tag
 * @property array<array-key, mixed>|null $result
 * @property string|null $failure_code
 * @property CarbonImmutable|null $deadline_at
 * @property int|null $completion_sequence
 * @property string|null $inverse_type
 * @property int|null $inverse_version
 * @property array<array-key, mixed>|null $inverse_input
 * @property EntryStatus|null $inverse_status
 * @property string|null $discharge_entry_id
 * @property string|null $dependency_entry_id
 * @property-read RoutineEntry|null $dependencyEntry
 * @property-read RoutineEntry|null $dischargeEntry
 * @property-read RequestDescription $request
 * @property-read Collection<int, RoutineAttempt> $routineAttempts
 * @property-read int|null $routine_attempts_count
 * @property-read Collection<int, RoutineCommandReceipt> $routineCommandReceipts
 * @property-read int|null $routine_command_receipts_count
 * @property-read Collection<int, RoutineUpdate> $routineUpdates
 * @property-read int|null $routine_updates_count
 * @property-read RoutineRun $workflow
 *
 * @mixin \Eloquent
 */
final class RoutineEntry extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;
    use RoutineEntryRelationApi;

    public $timestamps = false;

    protected $table = 'workflow_history';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'request_version' => 'integer',
            'input' => 'array',
            'status' => EntryStatus::class,
            'outcome_tag' => OutcomeTag::class,
            'result' => 'array',
            'deadline_at' => 'immutable_datetime',
            'completion_sequence' => 'integer',
            'inverse_version' => 'integer',
            'inverse_input' => 'array',
            'inverse_status' => EntryStatus::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Records the step's response at this place in the run, with the step that undoes it when there is one.
     *
     * @param  array<string, mixed>  $response
     */
    public function complete(array $response, int $sequence, RequestDescription|null $inverse = null): void
    {
        $this->result = $response;
        $this->status = EntryStatus::Completed;
        $this->outcome_tag = OutcomeTag::Returned;
        $this->completion_sequence = $sequence;

        if ($inverse !== null) {
            $this->setInverse($inverse);
        }

        $this->save();
    }

    /**
     * Records that the step failed with this code at this place in the run.
     */
    public function recordFailure(string $code, int $sequence): void
    {
        $this->status = EntryStatus::Completed;
        $this->outcome_tag = OutcomeTag::Thrown;
        $this->failure_code = $code;
        $this->completion_sequence = $sequence;
        $this->save();
    }

    /**
     * Keeps the step that undoes this one.
     */
    public function rememberInverse(RequestDescription $inverse): void
    {
        $this->setInverse($inverse);
        $this->save();
    }

    /**
     * Records that the step undoing this one ran.
     */
    public function completeInverse(): void
    {
        $this->inverse_status = EntryStatus::Completed;
        $this->save();
    }

    /**
     * Records that the cleanup entry made undoing this step unnecessary.
     */
    public function dischargeBy(self $cleanup): void
    {
        $this->inverse_status = EntryStatus::Discharged;
        $this->discharge_entry_id = $cleanup->id;
        $this->save();
    }

    /**
     * Holds back undoing this step until it can run.
     */
    public function deferInverse(): void
    {
        $this->inverse_status = EntryStatus::Blocked;
        $this->save();
    }

    // ----------[ Predicates ]----------

    public function isCompleted(): bool
    {
        return $this->status === EntryStatus::Completed;
    }

    // ----------[ Getters ]----------

    public function inverse(): RequestDescription|null
    {
        if ($this->hasIncompleteInverse()) {
            return null;
        }

        $type = new RoutineType($this->inverse_type, $this->inverse_version);

        return new RequestDescription($type, $this->inverse_input);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RequestDescription, never>
     */
    protected function request(): Attribute
    {
        return Accessor::get(function () {
            $type = new RoutineType($this->request_type, $this->request_version);

            return new RequestDescription($type, $this->input);
        });
    }

    // ----------[ Internals ]----------

    private function fillRequest(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline = null,
    ): void {
        $this->workflow_id = $position->workflowId;
        $this->stream = $position->stream;
        $this->position = $position->position;
        $this->request_type = $request->type->name;
        $this->request_version = $request->type->version;
        $this->input = $request->input;
        $this->status = EntryStatus::Pending;

        if ($deadline !== null) {
            $this->deadline_at = CarbonImmutable::instance($deadline);
        }
    }

    private function setInverse(RequestDescription $inverse): void
    {
        $this->inverse_type = $inverse->type->name;
        $this->inverse_version = $inverse->type->version;
        $this->inverse_input = $inverse->input;
        $this->inverse_status = EntryStatus::Pending;
    }

    // ----------[ Queries ]----------

    public static function intend(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline = null,
    ): self {
        $entry = new self();
        $entry->fillRequest($position, $request, $deadline);
        $entry->save();

        return $entry;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onWriter(Builder $query): void
    {
        $query->useWritePdo();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStreamFrom(Builder $query, HistoryPosition $position): void
    {
        $query->where('workflow_id', $position->workflowId)
            ->where('stream', $position->stream)
            ->where('position', '>=', $position->position)
            ->orderBy('position')
            ->limit(1);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inversesBefore(Builder $query, UndoSelection $selection): void
    {
        $statuses = [
            EntryStatus::Pending,
            EntryStatus::Blocked,
        ];

        $query->where('workflow_id', $selection->runId)
            ->where('completion_sequence', '<', $selection->beforeSequence)
            ->whereIn('inverse_status', $statuses)
            ->orderByDesc('completion_sequence');
    }

    /**
     * The dependency entry the record belongs to.
     *
     * @return BelongsTo<RoutineEntry, $this>
     */
    public function dependencyEntry(): BelongsTo
    {
        return $this->belongsTo(RoutineEntry::class, 'dependency_entry_id');
    }

    /**
     * The discharge entry the record belongs to.
     *
     * @return BelongsTo<RoutineEntry, $this>
     */
    public function dischargeEntry(): BelongsTo
    {
        return $this->belongsTo(RoutineEntry::class, 'discharge_entry_id');
    }

    /**
     * The workflow the record belongs to.
     *
     * @return BelongsTo<RoutineRun, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(RoutineRun::class, 'workflow_id');
    }

    /**
     * The routine attempts of the record.
     *
     * @return HasMany<RoutineAttempt, $this>
     */
    public function routineAttempts(): HasMany
    {
        return $this->hasMany(RoutineAttempt::class, 'entry_id');
    }

    /**
     * The routine command receipts of the record.
     *
     * @return HasMany<RoutineCommandReceipt, $this>
     */
    public function routineCommandReceipts(): HasMany
    {
        return $this->hasMany(RoutineCommandReceipt::class, 'entry_id');
    }

    /**
     * The routine updates of the record.
     *
     * @return HasMany<RoutineUpdate, $this>
     */
    public function routineUpdates(): HasMany
    {
        return $this->hasMany(RoutineUpdate::class, 'suspended_entry_id');
    }

    /**
     * @phpstan-assert-if-false !=null $this->inverse_type
     * @phpstan-assert-if-false !=null $this->inverse_version
     * @phpstan-assert-if-false !=null $this->inverse_input
     */
    private function hasIncompleteInverse(): bool
    {
        return $this->inverse_type === null || $this->inverse_version === null || $this->inverse_input === null;
    }
}
