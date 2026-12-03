<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\AgentFocusCleared;
use App\Agents\Events\AgentFocusMoved;
use App\Agents\Resources\AgentFocusResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\JournalModel;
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
 * @property-read mixed $record
 *
 * @mixin \Eloquent
 */
final class AgentFocus extends JournalModel implements ReadableModel
{
    use BoundedReads;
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
     * The agent's focus, locked; a new, unsaved one when it focuses on nothing yet.
     */
    public static function create(string $agentId): self
    {
        $focus = self::findLockedOfAgent($agentId);

        if ($focus instanceof self) {
            return $focus;
        }

        $focus = new self();
        $focus->agent_id = $agentId;

        return $focus;
    }

    // ----------[ Mutations ]----------

    /**
     * Moves the focus to the record; a record already in focus is left as it is.
     */
    public function moveTo(RecordIdentity $record): void
    {
        if ($this->exists && $this->holds($record)) {
            return;
        }

        $this->focused_type = $record->type;
        $this->focused_id = $record->id;
        $this->focused_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentFocusMoved($this->agent_id, $record->type, $record->id));
    }

    /**
     * Takes the record out of focus; a focus on another record, or on nothing, is left as it is.
     */
    public function clear(RecordIdentity $record): void
    {
        if (! $this->exists || ! $this->holds($record)) {
            return;
        }

        $this->delete();
        $this->raise(new AgentFocusCleared($this->agent_id, $record->type, $record->id));
    }

    // ----------[ Predicates ]----------

    public function holds(RecordIdentity $record): bool
    {
        return $this->focused_type === $record->type && $this->focused_id === $record->id;
    }

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * The agent's focus, locked; none before its first.
     */
    public static function findLockedOfAgent(string $agentId): self|null
    {
        return self::query()->ofAgent($agentId)->lockForUpdate()->first();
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
}
