<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Skills\Events\SkillRead;
use App\Deprecated\Skills\Events\SkillReadForgotten;
use App\Deprecated\Skills\Resources\SkillReadEntryResource;
use App\Deprecated\States\Data\ChangeOrigin;
use App\Deprecated\States\Data\FactAddress;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One proven read of a whole skill by a session's agent: every read is a row, so a second read after a compaction is a
 * second row. The rows only record what the operator may look at; nothing else reads them.
 *
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string $skill_key
 * @property ReadEvidence $evidence
 * @property CarbonImmutable $read_at
 * @property-read Agent $agent
 * @property-read AgentSession $agentSession
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SkillReadEntry extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use Linkable;
    use OrdersById;

    public const string CREATED_AT = 'read_at';

    public const null UPDATED_AT = null;

    protected $table = 'skill_reads';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'evidence' => ReadEvidence::class,
            'read_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records that the session's agent read the whole skill, with the evidence that proved it and the inbox it
     * was working in, when it was working in one.
     */
    public static function create(
        AgentSession $session,
        string $skillKey,
        ReadEvidence $evidence,
        FactAddress|null $address = null,
    ): self {
        $entry = new self();
        $entry->prepare($session, $skillKey, $evidence);
        $entry->saveAndAssert();
        $now = CarbonImmutable::now();
        $readAt = (int) $now->format('Uu');
        $origin = $entry->readOrigin($session, $now, $address);
        $entry->raise(new SkillRead($session->id, $skillKey, $evidence, $readAt, $origin));

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * Removes this read.
     */
    public function remove(): void
    {
        $this->delete();
        $this->raise(new SkillReadForgotten($this->session_id, $this->skill_key));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillReadEntryResource
    {
        return SkillReadEntryResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    // ----------[ Internals ]----------

    private function readOrigin(AgentSession $session, CarbonImmutable $now, FactAddress|null $address = null): ChangeOrigin
    {
        $agent = ActorReference::forAgent($session->agent_id);
        $source = RecordIdentity::of($this);

        return ChangeOrigin::of($this->id, $source, $now, $agent, $address);
    }

    private function prepare(AgentSession $session, string $skillKey, ReadEvidence $evidence): void
    {
        $this->agent_id = $session->agent_id;
        $this->session_id = $session->id;
        $this->skill_key = $skillKey;
        $this->evidence = $evidence;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }
}
