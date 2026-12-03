<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\AgentStopped;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;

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
 *
 * @mixin \Eloquent
 */
#[Table('agent_stops')]
final class AgentStop extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRows;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Records the agent's stop after this turn, once, and says whether this was the first record; the first record
     * raises that the agent stopped.
     */
    public static function create(string $turnId, Agent $agent, string $sessionId): bool
    {
        $stop = new self();
        $stop->id = $turnId;
        $stop->agent_id = $agent->id;
        $stop->parent_agent_id = $agent->parent_agent_id;
        $stop->session_id = $sessionId;

        $isFirstRecord = $stop->insertIfAbsent();

        if ($isFirstRecord) {
            $stop->raise(new AgentStopped($stop->agent_id, $stop->parent_agent_id, $stop->session_id, $stop->id));
        }

        return $isFirstRecord;
    }
}
