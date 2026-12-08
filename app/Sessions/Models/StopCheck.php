<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\AgentSessionScope;
use App\Models\Support\JournalModel;
use App\Processes\Dtos\StopCheckResult;
use App\Records\RecordMetadata;
use App\Sessions\Dtos\StartPolicy;
use App\Sessions\Dtos\StopCheckReference;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\Enums\StopCheckStatus;
use App\Sessions\Events\StopCheckCertified;
use App\Sessions\Events\StopCheckOpened;
use App\Sessions\Events\StopCheckSettled;
use App\Sessions\Models\Concerns\Api\StopCheckRelationApi;
use App\Sessions\Resources\StopCheckResource;
use App\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
 * @property-read RecordMetadata $record_metadata
 * @property-read StopCheckReference $reference
 * @property-read Collection<int, StopConditionResult> $results
 * @property-read int|null $results_count
 * @property-read StopCheckResult $result
 *
 * @mixin \Eloquent
 */
final class StopCheck extends JournalModel
{
    use Linkable;
    use OrdersById;
    use StopCheckRelationApi;

    /**
     * The most passed stops one certification pass certifies.
     */
    public const int CERTIFICATION_BATCH = 20;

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
     * Opens the attempt of the session's stop under its policy. The caller has asked that the stop has none yet.
     */
    public static function create(AgentSession $session, string $stopId, StartPolicy $policy): self
    {
        $attempt = new self();
        $attempt->prepare($session, $stopId, $policy);
        $attempt->saveAndAssert();
        $attempt->raise(new StopCheckOpened($attempt->id, $attempt->session_id));

        return $attempt;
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

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): StopCheckResource
    {
        return StopCheckResource::from($this);
    }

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
     * The attempt's status with how each of its conditions ended and its summary.
     *
     * @return Attribute<StopCheckResult, never>
     */
    protected function result(): Attribute
    {
        return Accessor::get(function () {
            $statuses = [];
            $summaries = [];

            foreach ($this->results as $result) {
                $statuses[$result->condition_key] = $result->status;
                $summaries[$result->condition_key] = $result->summary;
            }

            return new StopCheckResult($this->status, $statuses, $summaries);
        });
    }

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

    private function prepare(AgentSession $session, string $stopId, StartPolicy $policy): void
    {
        $this->agent_id = $session->agent_id;
        $this->session_id = $session->id;
        $this->stop_id = $stopId;
        $this->policy_digest = $policy->digest();
        $this->workspace_generation = self::FIRST_GENERATION;
        $this->condition_hashes = $policy->stopConditions->definitionHashes();
        $this->status = StopCheckStatus::Pending;
    }

    // ----------[ Scopes ]----------

    /**
     * The attempt of the stop hook, whichever session reads it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofStopInAnySession(Builder $query, StopIdentity $stop): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class)->ofStop($stop);
    }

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
     * A batch of the passed attempts not certified yet, in any session, oldest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function certificationBatch(Builder $query): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class)
            ->inState(StopCheckStatus::Passed)
            ->uncertified()
            ->oldestFirst()
            ->limit(self::CERTIFICATION_BATCH);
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
        $query->with('results');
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
