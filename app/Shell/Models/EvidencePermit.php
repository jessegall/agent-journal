<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Processes\Models\ProcessRun;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\PermitLimit;
use App\Shell\Dtos\PermittedLine;
use App\Shell\Events\EvidencePermitConsumed;
use App\Shell\Events\EvidencePermitExpired;
use App\Shell\Exceptions\EvidencePermitRefused;
use App\Shell\Resources\EvidencePermitResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $working_folder
 * @property string $source_line
 * @property string $source_digest
 * @property string $classification_digest
 * @property list<string> $approved_classes
 * @property string $runner_type
 * @property string $runner_id
 * @property int $byte_cap
 * @property int $seconds_cap
 * @property CarbonImmutable $expires_at
 * @property string|null $request_id
 * @property CarbonImmutable|null $consumed_at
 * @property string|null $process_run_id
 * @property string|null $shell_request_id
 * @property DataCollection<int, ShellRule> $candidate_rules
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ProcessRun|null $processRun
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 * @property-read ShellRequest|null $shellRequest
 *
 * @mixin \Eloquent
 */
final class EvidencePermit extends JournalModel implements ProjectOwned
{
    use Linkable;
    use ProjectMembership;

    /**
     * @return array<string, string>
     *
     * @column approved_classes list<string>
     */
    protected function casts(): array
    {
        return [
            'approved_classes' => 'array',
            'byte_cap' => 'integer',
            'seconds_cap' => 'integer',
            'expires_at' => 'immutable_datetime',
            'consumed_at' => 'immutable_datetime',
            'candidate_rules' => DataCollection::class.':'.ShellRule::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The permit to run one exact line once under the runner's actor, within the limits: the owner's own, or, for a
     * request, the permit for one sample of its line, classified with the declarations the owner approved for it.
     *
     * @param  list<ShellRule>  $candidateRules
     */
    public static function create(
        Project $project,
        PermittedLine $line,
        ActorReference $runner,
        PermitLimit $limits,
        ShellRequest|null $request,
        array $candidateRules,
    ): self {
        $permit = new self();
        $permit->setPermit($project, $line, $runner, $limits, $request, $candidateRules);
        $permit->save();

        return $permit;
    }

    // ----------[ Mutations ]----------

    /**
     * Uses the permit for its run; a failed spawn or capture later still leaves it used.
     */
    public function consume(string $requestId, ProcessRun $run): void
    {
        $this->request_id = $requestId;
        $this->consumed_at = CarbonImmutable::now();
        $this->process_run_id = $run->id;
        $this->saveAndAssert();
        $this->raise(new EvidencePermitConsumed($this->id, $run->id));
    }

    /**
     * The permit expires now; it can no longer start an evidence run.
     */
    public function expire(): void
    {
        $this->expires_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new EvidencePermitExpired($this->id));
    }

    // ----------[ Predicates ]----------

    public function wasStartedBy(string $requestId): bool
    {
        return $this->consumed_at !== null && $this->request_id === $requestId;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): EvidencePermitResource
    {
        return EvidencePermitResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Checks that this actor may use the permit now for this request; the same request id again is allowed and the
     * caller returns the run it already started.
     *
     * @throws EvidencePermitRefused
     */
    public function assertUsable(ActorReference $runner, string $requestId, string $classificationDigest): void
    {
        if ($this->hasDifferentRunner($runner)) {
            throw EvidencePermitRefused::otherActor();
        }

        if ($this->wasConsumedForAnotherRequest($requestId)) {
            throw EvidencePermitRefused::consumed();
        }

        if ($this->hasExpiredUnused()) {
            throw EvidencePermitRefused::expired();
        }

        if ($this->hasChangedClassification($classificationDigest)) {
            throw EvidencePermitRefused::changed();
        }
    }

    // ----------[ Internals ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sampling(Builder $query, ShellRequest $request): void
    {
        $query->where('shell_request_id', $request->id)->whereNotNull('process_run_id');
    }

    /**
     * @param  list<ShellRule>  $candidateRules
     */
    private function setPermit(
        Project $project,
        PermittedLine $line,
        ActorReference $runner,
        PermitLimit $limits,
        ShellRequest|null $request,
        array $candidateRules,
    ): void {
        $this->project_id = $project->id;
        $this->working_folder = $line->workingFolder;
        $this->source_line = $line->line;
        $this->source_digest = hash('sha256', $line->line);
        $this->classification_digest = $line->classificationDigest;
        $this->approved_classes = $line->approvedClasses;
        $this->runner_type = $runner->type;
        $this->runner_id = $runner->id;
        $this->byte_cap = $limits->byteCap;
        $this->seconds_cap = $limits->secondsCap;
        $this->expires_at = CarbonImmutable::now()->addMinutes($limits->minutesValid);
        $this->shell_request_id = $request?->id;
        $this->candidate_rules = ShellRule::collect($candidateRules, DataCollection::class);
    }

    // ----------[ Scopes ]----------

    /**
     * The rows of the given command request.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofShellRequest(Builder $query, string $requestId): void
    {
        $query->where('shell_request_id', $requestId);
    }

    /**
     * The ids of the runs the request's permits started, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runIdsOfShellRequest(Builder $query, string $requestId): void
    {
        $query->ofShellRequest($requestId)->select('process_run_id');
    }

    /**
     * The rows by consumed at descending, then id descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestConsumedFirst(Builder $query): void
    {
        $query->orderByDesc('consumed_at');
        $query->orderByDesc('id');
    }

    /**
     * The process run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function processRun(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id');
    }

    /**
     * The shell request the record belongs to.
     *
     * @return BelongsTo<ShellRequest, $this>
     */
    public function shellRequest(): BelongsTo
    {
        return $this->belongsTo(ShellRequest::class, 'shell_request_id');
    }

    private function hasChangedClassification(string $digest): bool
    {
        return $this->classification_digest !== $digest;
    }

    private function hasDifferentRunner(ActorReference $runner): bool
    {
        return $this->runner_type !== $runner->type || $this->runner_id !== $runner->id;
    }

    /** @phpstan-assert-if-true !=null $this->consumed_at */
    private function wasConsumedForAnotherRequest(string $requestId): bool
    {
        return $this->consumed_at !== null && $this->request_id !== $requestId;
    }

    /** @phpstan-assert-if-true =null $this->consumed_at */
    private function hasExpiredUnused(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isPast();
    }
}
