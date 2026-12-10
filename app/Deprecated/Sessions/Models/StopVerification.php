<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\AgentSessionScope;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\FiltersBySessions;
use App\Deprecated\Sessions\Dtos\StartPolicy;
use App\Deprecated\Sessions\Dtos\StopIdentity;
use App\Deprecated\Sessions\Dtos\StopVerificationReference;
use App\Deprecated\Sessions\Dtos\StopVerificationResult;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Events\StopVerificationCertified;
use App\Deprecated\Sessions\Events\StopVerificationOpened;
use App\Deprecated\Sessions\Events\StopVerificationSettled;
use App\Deprecated\Sessions\Models\Concerns\Api\StopVerificationRelationApi;
use App\Deprecated\Sessions\Resources\StopVerificationResource;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Deprecated\Sessions\Models\StopConditionResult;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string $stop_id
 * @property string $policy_digest
 * @property int $workspace_generation
 * @property array<string,string> $condition_hashes
 * @property StopVerificationStatus $status
 * @property string|null $submission_digest
 * @property string|null $run_instruction_id
 * @property CarbonImmutable|null $certified_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AgentSession $agentSession
 * @property-read RecordMetadata $record_metadata
 * @property-read StopVerificationReference $reference
 * @property-read StopVerificationResult $result
 * @property-read Collection<int, StopConditionResult> $results
 * @property-read int|null $results_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class StopVerification extends JournalModel
{
    use FiltersBySessions;
    use Linkable;
    use OrdersById;
    use StopVerificationRelationApi;

    /**
     * The most passed stops one certification pass certifies.
     */
    public const int CERTIFICATION_BATCH_LIMIT = 20;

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
            'status' => StopVerificationStatus::class,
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
        $attempt->raise(new StopVerificationOpened($attempt->id, $attempt->session_id));

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that one submission of the host's results settled the attempt, with the reasons of its refusing
     * conditions.
     */
    public function settle(StopVerificationStatus $status, string $submissionDigest, string $failureSummary): void
    {
        $this->status = $status;
        $this->submission_digest = $submissionDigest;
        $this->saveAndAssert();
        $outcome = $this->outcomeOf($failureSummary);
        $this->raise(new StopVerificationSettled($this->id, $this->session_id, $status, $outcome));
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
        $this->raise(new StopVerificationCertified($this->id));
    }

    // ----------[ Predicates ]----------

    public function isSettled(): bool
    {
        return $this->status !== StopVerificationStatus::Pending;
    }

    public function isCertified(): bool
    {
        return $this->certified_at !== null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): StopVerificationResource
    {
        return StopVerificationResource::from($this);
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
     * @return Attribute<StopVerificationResult, never>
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

            return new StopVerificationResult($this->status, $statuses, $summaries);
        });
    }

    /**
     * @return Attribute<StopVerificationReference, never>
     */
    protected function reference(): Attribute
    {
        return Accessor::get(fn () => new StopVerificationReference($this->id));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<StopConditionResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(StopConditionResult::class);
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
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
        $this->status = StopVerificationStatus::Pending;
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
     * The attempts in that state.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inState(Builder $query, StopVerificationStatus $status): void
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
        $query->where('status', '!=', StopVerificationStatus::Pending->value);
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
            ->inState(StopVerificationStatus::Passed)
            ->uncertified()
            ->oldestFirst()
            ->limit(self::CERTIFICATION_BATCH_LIMIT);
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
