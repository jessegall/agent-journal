<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Scripts\Dtos\StopCheckReference;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Events\StopCheckCertified;
use App\Sessions\Events\StopCheckOpened;
use App\Sessions\Events\StopCheckSettled;
use App\Sessions\Resources\StopCheckResource;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalModel;
use App\Support\Reads\Dtos\RelationRead;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string $stop_id
 * @property string $policy_digest
 * @property int $workspace_generation
 * @property array<string,string> $condition_hashes
 * @property StopCheckStatus $status
 * @property string|null $submission_digest
 * @property string|null $run_instruction_id
 * @property CarbonImmutable|null $certified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $reference
 * @property-read Collection<int, StopConditionResult> $results
 * @property-read int|null $results_count
 *
 * @mixin \Eloquent
 */
final class StopCheck extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    /**
     * The workspace generation every attempt is asked under until the host counts the changes it admits.
     */
    public const int FIRST_GENERATION = 0;

    /**
     * @return array<string, string>
     *
     * @column condition_hashes array<string,string>
     */
    protected function casts(): array
    {
        return [
            'workspace_generation' => 'integer',
            'condition_hashes' => 'array',
            'status' => StopCheckStatus::class,
            'certified_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The attempt of the stop under the session's policy, opened once: a retried stop finds the one it opened.
     */
    public static function create(StopIdentity $stop, StartPolicy $policy): self
    {
        $attempt = new self();
        $attempt->prepare($stop, $policy);

        if ($attempt->insertIfAbsent()) {
            $attempt->raise(new StopCheckOpened($attempt->id, $attempt->session_id));
        }

        return self::findOfStop($stop);
    }

    // ----------[ Mutations ]----------

    /**
     * Records that one submission of the host's results settled the attempt, with the reasons of its refusing
     * conditions.
     */
    public function settle(StopCheckStatus $status, string $submissionDigest, string $failureSummary): void
    {
        $this->status = $status;
        $this->submission_digest = $submissionDigest;
        $this->saveAndAssert();
        $this->raise(new StopCheckSettled($this->id, $this->session_id, $status, $this->outcomeOf($failureSummary)));
    }

    /**
     * Marks this passed attempt as the certificate of the session's completion, once.
     */
    public function certify(): void
    {
        if ($this->isCertified()) {
            return;
        }

        $this->certified_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new StopCheckCertified($this->id));
    }

    // ----------[ Predicates ]----------

    public function isSettled(): bool
    {
        return $this->status !== StopCheckStatus::Pending;
    }

    public function isCertified(): bool
    {
        return $this->certified_at !== null;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): StopCheckResource
    {
        return StopCheckResource::from($this);
    }

    // ----------[ Answers ]----------

    /**
     * The attempt's outcome: the same for two attempts that settled alike, with the same failures under the same
     * policy and workspace generation.
     */
    public function outcomeOf(string $failureSummary): string
    {
        $outcome = implode("\n", [
            $this->status->value,
            $this->policy_digest,
            (string) $this->workspace_generation,
            $failureSummary,
        ]);

        return hash('sha256', $outcome);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<StopCheckReference, never>
     */
    protected function reference(): Attribute
    {
        return Accessor::get(fn () => new StopCheckReference($this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<StopConditionResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(StopConditionResult::class);
    }

    // ----------[ Internals ]----------

    private function prepare(StopIdentity $stop, StartPolicy $policy): void
    {
        $this->agent_id = $stop->agentId;
        $this->session_id = $stop->sessionId;
        $this->stop_id = $stop->stopId;
        $this->policy_digest = $policy->digest();
        $this->workspace_generation = self::FIRST_GENERATION;
        $this->condition_hashes = $policy->stopConditions->definitionHashes();
        $this->status = StopCheckStatus::Pending;
    }

    // ----------[ Queries ]----------

    /**
     * The agent whose session made the attempt, as the actor that asks for help when its stop is held.
     */
    public static function resolveAgentOf(StopCheckReference $attempt): ActorReference
    {
        $sessionId = self::query()->withoutGlobalScope(AgentSessionScope::class)->findOrFail($attempt->attemptId)
            ->session_id;

        return ActorReference::ofClass(Agent::class, AgentSession::findById($sessionId)->agent_id);
    }

    /**
     * Attempts whose final checks passed and whose work is not yet certified, oldest first: their stop was answered
     * before the host reported, or never came back.
     *
     * @return list<self>
     */
    public static function findPassedUncertified(int $limit): array
    {
        $checks = self::query()
            ->withoutGlobalScope(AgentSessionScope::class)
            ->inState(StopCheckStatus::Passed)
            ->uncertified()
            ->oldestFirst()
            ->limit($limit)
            ->get();

        return array_values($checks->all());
    }

    /**
     * The check of this stop once it was opened, whichever session's.
     *
     * @return Option<self>
     */
    public static function findOpenedFor(StopIdentity $stop): Option
    {
        $check = self::query()->withoutGlobalScope(AgentSessionScope::class)->ofStop($stop)->first();

        return Option::fromValue($check);
    }

    /**
     * The check of this stop, whichever session's.
     */
    public static function findOfStop(StopIdentity $stop): self
    {
        return self::query()->withoutGlobalScope(AgentSessionScope::class)->ofStop($stop)->sole();
    }

    // ----------[ Scopes ]----------

    /**
     * The attempt of the stop hook.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofStop(Builder $query, StopIdentity $stop): void
    {
        $query->where('session_id', $stop->sessionId)->where('stop_id', $stop->stopId);
    }

    /**
     * The attempts of the sessions.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofSessions(Builder $query, array $ids): void
    {
        $query->whereIn('session_id', $ids);
    }

    /**
     * The attempts in that state.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inState(Builder $query, StopCheckStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * The attempts no longer pending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function settled(Builder $query): void
    {
        $query->where('status', '!=', StopCheckStatus::Pending->value);
    }

    /**
     * The attempts not certified yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function uncertified(Builder $query): void
    {
        $query->whereNull('certified_at');
    }

    /**
     * The attempts of every session, not only the current one: a host reports results for any.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acrossSessions(Builder $query): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class);
    }

    /**
     * The attempts with their results loaded, at most fifty of each, which is all a host reports.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withResults(Builder $query): void
    {
        $query->with(['results' => RelationRead::complete(max: 50)->constraint()]);
    }

    /**
     * The attempt whose conditions run under the run_limited order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function underRunInstruction(Builder $query, string $instructionId): void
    {
        $query->where('run_instruction_id', $instructionId);
    }
}
