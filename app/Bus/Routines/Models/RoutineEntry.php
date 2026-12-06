<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\EntryStatus;
use App\Bus\Routines\HistoryPosition;
use App\Bus\Routines\OutcomeTag;
use App\Bus\Routines\RequestDescription;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\UndoSelection;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\HasUlidKey;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $workflow_id
 * @property string $stream
 * @property int $position
 * @property string $request_type
 * @property int $request_version
 * @property array<string|int, mixed> $input
 * @property EntryStatus $status
 * @property OutcomeTag|null $outcome_tag
 * @property array<string, mixed>|null $result
 * @property CarbonImmutable|null $deadline_at
 * @property string|null $failure_code
 * @property int|null $completion_sequence
 * @property string|null $inverse_type
 * @property int|null $inverse_version
 * @property array<string|int, mixed>|null $inverse_input
 * @property EntryStatus|null $inverse_status
 * @property string|null $discharge_entry_id
 */
final class RoutineEntry extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;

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

    // ----------[ Constructors ]----------

    public static function intend(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline,
    ): self {
        $entry = new self();
        $entry->fillRequest($position, $request, $deadline);
        $entry->save();

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * @param  array<string, mixed>  $response
     */
    public function complete(array $response, int $sequence, RequestDescription|null $inverse): void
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

    public function recordFailure(string $code, int $sequence): void
    {
        $this->status = EntryStatus::Completed;
        $this->outcome_tag = OutcomeTag::Thrown;
        $this->failure_code = $code;
        $this->completion_sequence = $sequence;
        $this->save();
    }

    public function rememberInverse(RequestDescription $inverse): void
    {
        $this->setInverse($inverse);
        $this->save();
    }

    public function completeInverse(): void
    {
        $this->inverse_status = EntryStatus::Completed;
        $this->save();
    }

    public function dischargeBy(self $cleanup): void
    {
        $this->inverse_status = EntryStatus::Discharged;
        $this->discharge_entry_id = $cleanup->id;
        $this->save();
    }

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

    public function request(): RequestDescription
    {
        $type = new RoutineType($this->request_type, $this->request_version);

        return new RequestDescription($type, $this->input);
    }

    public function inverse(): RequestDescription|null
    {
        if ($this->inverse_type === null || $this->inverse_version === null || $this->inverse_input === null) {
            return null;
        }

        $type = new RoutineType($this->inverse_type, $this->inverse_version);

        return new RequestDescription($type, $this->inverse_input);
    }

    // ----------[ Internals ]----------

    private function fillRequest(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline,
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
}
