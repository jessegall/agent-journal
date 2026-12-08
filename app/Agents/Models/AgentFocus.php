<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\AgentFocusCleared;
use App\Agents\Events\AgentFocusMoved;
use App\Agents\Resources\AgentFocusResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $focused_type
 * @property string $focused_id
 * @property CarbonImmutable $focused_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordIdentity $record
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class AgentFocus extends JournalModel
{
    use Linkable;

    protected $table = 'agent_focuses';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'focused_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The focus of an agent that focused on nothing yet, on the record.
     */
    public static function create(string $agentId, RecordIdentity $record): self
    {
        $focus = new self();
        $focus->agent_id = $agentId;
        $focus->moveTo($record);

        return $focus;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the focus to the record; a record already in focus is left as it is.
     */
    public function moveTo(RecordIdentity $record): void
    {
        if ($this->isFocusingOn($record)) {
            return;
        }

        $this->focused_type = $record->type;
        $this->focused_id = $record->id;
        $this->focused_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentFocusMoved($this->agent_id, $record));
    }

    /**
     * Takes the focused record out of focus, leaving the agent focused on nothing.
     */
    public function remove(): void
    {
        $record = $this->record;
        $this->delete();
        $this->raise(new AgentFocusCleared($this->agent_id, $record));
    }

    // ----------[ Predicates ]----------

    public function holds(RecordIdentity $record): bool
    {
        return $this->focused_type === $record->type && $this->focused_id === $record->id;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentFocusResource
    {
        return AgentFocusResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RecordIdentity, never>
     */
    protected function record(): Attribute
    {
        return Accessor::get(fn () => new RecordIdentity($this->focused_type, $this->focused_id));
    }

    // ----------[ Scopes ]----------

    /**
     * The focuses on any of the records.
     *
     * @param  Builder<self>  $query
     * @param  list<RecordIdentity>  $records
     */
    #[Scope]
    protected function onRecords(Builder $query, array $records): void
    {
        $query->where(fn (Builder $any) => $any->focusedOnAnyOf($records));
    }

    /**
     * The agent's focus.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<RecordIdentity>  $records
     */
    #[Scope]
    protected function focusedOnAnyOf(Builder $query, array $records): void
    {
        foreach ($records as $record) {
            $query->orWhere(fn (Builder $one) => $one->where('focused_type', $record->type)
                ->where('focused_id', $record->id));
        }
    }

    private function isFocusingOn(RecordIdentity $record): bool
    {
        return $this->exists && $this->holds($record);
    }
}
