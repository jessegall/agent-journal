<?php

declare(strict_types=1);

namespace App\Skills\Models;

use App\Actors\ActorReference;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Skills\Enums\ReadEvidence;
use App\Skills\Events\SkillRead;
use App\Skills\Events\SkillReadForgotten;
use App\Skills\Resources\SkillReadEntryResource;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Concerns\OrdersById;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
 *
 * @mixin \Eloquent
 */
final class SkillReadEntry extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    public const string CREATED_AT = 'read_at';

    public const null UPDATED_AT = null;

    private const int FORGET_BATCH = 100;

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
     * Records that the session's agent read the whole skill, with the evidence that proved it and the conversation it
     * was working in, when it was working in one.
     */
    public static function create(
        AgentSession $session,
        string $skillKey,
        ReadEvidence $evidence,
        FactAddress|null $address,
    ): self {
        $entry = new self();
        $entry->prepare($session, $skillKey, $evidence);
        $entry->saveAndAssert();
        $fact = $entry->readFact($session, $skillKey, $evidence, $address);
        $entry->raise($fact);

        return $entry;
    }

    // ----------[ Mutations ]----------

    /**
     * Forgets this read.
     */
    public function forget(): void
    {
        $this->delete();
        $this->raise(new SkillReadForgotten($this->session_id, $this->skill_key));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillReadEntryResource
    {
        return SkillReadEntryResource::from($this);
    }

    // ----------[ Internals ]----------

    private function readFact(
        AgentSession $session,
        string $skillKey,
        ReadEvidence $evidence,
        FactAddress|null $address,
    ): SkillRead {
        $now = CarbonImmutable::now();
        $readAt = (int) $now->format('Uu');
        $agent = ActorReference::forAgent($session->agent_id);
        $origin = ChangeOrigin::of($this->id, RecordIdentity::of($this), $now, $agent, $address);

        return new SkillRead($session->id, $skillKey, $evidence, $readAt, $origin);
    }

    private function prepare(AgentSession $session, string $skillKey, ReadEvidence $evidence): void
    {
        $this->agent_id = $session->agent_id;
        $this->session_id = $session->id;
        $this->skill_key = $skillKey;
        $this->evidence = $evidence;
    }

    // ----------[ Queries ]----------

    /**
     * Whether this read, still kept, is the recipient's own: only the agent that read a skill is shown it.
     */
    public static function isOwnedByRecipient(RecordIdentity $entry, ActorReference $recipient): bool
    {
        if (! $recipient->isAgent() || $entry->type !== self::linkType()) {
            return false;
        }

        return self::query()->whereKey($entry->id)->ofAgent($recipient->actorId())->exists();
    }

    /**
     * The next batch of the agent's reads, oldest first; none once every read was forgotten.
     *
     * @return Collection<int, self>
     */
    public static function findBatchOfAgent(string $agentId): Collection
    {
        return self::query()->ofAgent($agentId)->limit(self::FORGET_BATCH)->get();
    }

    /**
     * The session's newest reads, newest first.
     *
     * @return list<self>
     */
    public static function findLatestOfSession(string $sessionId, int $limit): array
    {
        $entries = self::query()->ofSession($sessionId)->newestFirst()->limit($limit)->get();

        return array_values($entries->all());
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

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }
}
