<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Dtos\RecordedToolCall;
use App\Agents\Events\AgentToolCallDropped;
use App\Agents\Resources\AgentToolCallResource;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Support\Concerns\OrdersByCreation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentToolCall extends JournalModel
{
    use BelongsToOneActor;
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
    public static function create(Agent $agent, RecordedToolCall $call): self
    {
        $record = new self();
        $record->setCall(ActorReference::of($agent), $call);
        $record->save();

        return $record;
    }

    // ----------[ Mutations ]----------

    /**
     * Drops the call from the agent's log.
     */
    public function remove(): void
    {
        $this->deleteAndAssert();
        $this->raise(new AgentToolCallDropped($this->id, $this->actor_id));
    }

    // ----------[ Predicates ]----------

    public function isRefused(): bool
    {
        return $this->outcome !== self::OUTCOME_SUCCEEDED;
    }

    // ----------[ Getters ]----------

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
