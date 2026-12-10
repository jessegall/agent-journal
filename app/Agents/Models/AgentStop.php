<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\AgentStopped;
use App\Agents\Resources\AgentStopResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Concerns\BelongsToSession;
use App\Sessions\Contracts\SessionRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One stop of an agent, recorded once under the turn it stopped after: the agent, the parent it had then and the
 * session. A stop reported again finds its row and raises nothing.
 *
 * @property string $id
 * @property string $agent_id
 * @property string|null $parent_agent_id
 * @property string $session_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Agent $agent
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('agent_stops')]
final class AgentStop extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Records the agent's stop after this turn and raises that the agent stopped. The caller has asked that the turn
     * has no stop yet.
     */
    public static function create(string $turnId, Agent $agent, string $sessionId): void
    {
        $stop = new self();
        $stop->id = $turnId;
        $stop->agent_id = $agent->id;
        $stop->parent_agent_id = $agent->parent_agent_id;
        $stop->session_id = $sessionId;

        $stop->saveAndAssert();

        $stop->raise(new AgentStopped($stop->agent_id, $stop->parent_agent_id, $stop->session_id, $stop->id));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentStopResource
    {
        return AgentStopResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The agent the record belongs to.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id');
    }
}
