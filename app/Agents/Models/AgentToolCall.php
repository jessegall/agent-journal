<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Events\AgentToolCallDropped;
use App\Agents\Resources\AgentToolCallResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Exceptions\ModelMissing;
use App\Records\Contracts\ReadableModel;
use App\Support\Concerns\OrdersByCreation;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * One MCP tool call of an agent, kept in its rolling log of the newest calls: the arguments it sent and the answer it
 * got, each as the JSON text that passed.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $tool
 * @property string $arguments
 * @property string $answer
 * @property string $outcome
 * @property int $milliseconds
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
final class AgentToolCall extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;
    use OrdersByCreation;

    /**
     * The most calls an agent's log keeps; an older one is dropped when a newer one is recorded.
     */
    public const int LOG_LIMIT = 1000;

    /**
     * The outcome of a call that was answered, not refused; a refused call's outcome is its refusal's code.
     */
    public const string OUTCOME_SUCCEEDED = 'ok';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'milliseconds' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the call in the agent's log.
     */
    public static function create(ActorReference $agent, RecordedToolCall $call): self
    {
        $record = new self();
        $record->setCall($agent, $call);
        $record->save();

        return $record;
    }

    // ----------[ Mutations ]----------

    /**
     * Drops the call from the agent's log.
     */
    public function drop(): void
    {
        $this->deleteAndAssert();
        $this->raise(new AgentToolCallDropped($this->id, $this->actor_id));
    }

    // ----------[ Predicates ]----------

    public function isRefused(): bool
    {
        return $this->outcome !== self::OUTCOME_SUCCEEDED;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentToolCallResource
    {
        return AgentToolCallResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setCall(ActorReference $agent, RecordedToolCall $call): void
    {
        $this->tool = $call->tool;
        $this->arguments = $call->arguments;
        $this->answer = $call->reply;
        $this->outcome = $call->outcome;
        $this->milliseconds = $call->milliseconds;
        $this->belongTo($agent);
    }

    // ----------[ Queries ]----------

    /**
     * The agent's logged calls, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findNewestOf(ActorReference $agent): Collection
    {
        return self::query()->ownedBy($agent)->newestFirst()->limit(self::LOG_LIMIT)->get();
    }

    /**
     * The agent's calls made between the two moments, newest first, at most a log's worth.
     *
     * @return list<self>
     */
    public static function findNewestOfDuring(
        ActorReference $agent,
        CarbonImmutable $from,
        CarbonImmutable $until,
    ): array {
        $calls = self::query()->ownedBy($agent)->madeBetween($from, $until)->newestFirst()->limit(self::LOG_LIMIT)
            ->get();

        return array_values($calls->all());
    }

    /**
     * The agent's calls past the newest the log keeps, at most a log's worth at a time.
     *
     * @return Collection<int, self>
     */
    public static function findPastLimitOf(ActorReference $agent): Collection
    {
        return self::query()->ownedBy($agent)->newestFirst()->offset(self::LOG_LIMIT)->limit(self::LOG_LIMIT)->get();
    }

    /**
     * One call of an agent's log, by its id; a call of another agent is missing.
     */
    public static function findRequiredOf(string $agentId, string $id): self
    {
        $agent = ActorReference::of(Agent::findRequired($agentId));

        return self::query()->ownedBy($agent)->whereKey($id)->firstOption()
            ->getOrThrow(ModelMissing::for(self::class, $id));
    }

    // ----------[ Scopes ]----------

    /**
     * Calls in the order they were made, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function madeBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->whereBetween('created_at', [$from, $until]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }
}
