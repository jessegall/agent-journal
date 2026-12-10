<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasActorColumns;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Dtos\NextStep;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Events\ShellRequestStatusChanged;
use App\Deprecated\Shell\Exceptions\RequestTransitionRefused;
use App\Deprecated\Shell\Models\Concerns\Api\ShellRequestRelationApi;
use App\Deprecated\Shell\Resources\ShellRequestResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use PhpOption\Option;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\EvidenceRead;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\RuleProposalRevision;

/**
 * @property string $id
 * @property string $project_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $operation
 * @property string $binding_digest
 * @property string $source_digest
 * @property string $source_excerpt
 * @property string $source_line
 * @property string $working_folder
 * @property RequestPauseReason $pause_reason
 * @property RequestStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, EvidencePermit> $consumedSamplingPermitsNewestFirst
 * @property-read int|null $consumed_sampling_permits_newest_first_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, EvidencePermit> $evidencePermits
 * @property-read int|null $evidence_permits_count
 * @property-read NextStep $next_step
 * @property-read Project $project
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RuleProposalRevision> $proposalRevisions
 * @property-read int|null $proposal_revisions_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ReaderProof> $readerProofs
 * @property-read int|null $reader_proofs_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ReaderRevision> $readerRevisions
 * @property-read int|null $reader_revisions_count
 * @property-read RecordMetadata $record_metadata
 * @property-read RuleProposal|null $ruleProposal
 * @property-read \Illuminate\Database\Eloquent\Collection<int, RuleProposal> $ruleProposals
 * @property-read int|null $rule_proposals_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, SegmentRun> $sampledSegments
 * @property-read int|null $sampled_segments_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ShellRequest extends JournalModel implements ProjectOwned, RootModel
{
    use HasActorColumns;
    use Linkable;
    use ProjectMembership;
    use ShellRequestRelationApi;

    public const int EXCERPT_LENGTH = 200;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pause_reason' => RequestPauseReason::class,
            'status' => RequestStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new request holding the actor's command line in the project, collecting its declaration first.
     */
    public static function create(Project $project, ActorReference $actor, OpenShellRequestCommand $command): self
    {
        $shellRequest = new self();
        $shellRequest->setOpenRequest($project, $actor, $command);
        $shellRequest->save();

        return $shellRequest;
    }

    // ----------[ Mutations ]----------

    /**
     * The collected declaration goes to the owner, who approves its first sample.
     *
     * @throws RequestTransitionRefused
     */
    public function propose(): void
    {
        $this->moveTo(RequestStatus::AwaitingSampleApproval);
    }

    /**
     * The owner approves one more sample: the first, or one for an exit branch the earlier samples did not reach.
     *
     * @throws RequestTransitionRefused
     */
    public function approveSample(): void
    {
        $this->moveTo(RequestStatus::ReadyForSample);
    }

    /**
     * The approved sample starts running.
     *
     * @throws RequestTransitionRefused
     */
    public function startSample(): void
    {
        $this->moveTo(RequestStatus::CapturingSample);
    }

    /**
     * The sample run ended with evidence to prove a reader against.
     *
     * @throws RequestTransitionRefused
     */
    public function finishSample(): void
    {
        $this->moveTo(RequestStatus::AwaitingProof);
    }

    /**
     * The sample run ended without usable evidence; another sample needs the owner's explicit approval again.
     *
     * @throws RequestTransitionRefused
     */
    public function retrySample(): void
    {
        $this->moveTo(RequestStatus::AwaitingSampleApproval);
    }

    /**
     * A reader proved itself on the samples, so the owner may approve the request.
     *
     * @throws RequestTransitionRefused
     */
    public function prove(): void
    {
        $this->moveTo(RequestStatus::AwaitingApproval);
    }

    /**
     * The owner approved a test, check or build with its proven reader; only a proven request awaits that.
     *
     * @throws RequestTransitionRefused
     */
    public function approve(): void
    {
        $this->assertAwaitingApproval();
        $this->moveTo(RequestStatus::Active);
    }

    /**
     * The owner approved a declaration that is no test, check or build: it needs no reader, so no sample or proof.
     *
     * @throws RequestTransitionRefused
     */
    public function approveOrdinary(): void
    {
        $this->moveTo(RequestStatus::Active);
    }

    /**
     * A revised declaration or reader starts the collection again; earlier samples and proofs stay recorded.
     *
     * @throws RequestTransitionRefused
     */
    public function revise(): void
    {
        $this->moveTo(RequestStatus::CollectingDeclaration);
    }

    /**
     * A new proposal revision answers the request: a revision after a sample or proof starts the collection again,
     * and a complete one moves the request on to its evidence sample.
     *
     * @throws RequestTransitionRefused
     */
    public function replyWith(RuleProposal $proposal): void
    {
        if ($this->status->restartsCollection()) {
            $this->revise();
        }

        if ($this->hasPendingDeclaration($proposal)) {
            $this->propose();
        }
    }

    /**
     * The owner refused the request.
     *
     * @throws RequestTransitionRefused
     */
    public function markRefused(): void
    {
        $this->moveTo(RequestStatus::Refused);
    }

    /**
     * The request's author cancelled it.
     *
     * @throws RequestTransitionRefused
     */
    public function cancelEdition(): void
    {
        $this->moveTo(RequestStatus::Cancelled);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the request takes a proven reader: after its sample, or before any, when its agent proves the reader on
     * its own runs of the command instead of a sample the owner allows.
     */
    public function awaitsProof(): bool
    {
        return $this->status->awaitsProof();
    }

    /**
     * Whether the request's actor read the run's envelope and at least one range of every stream its segments wrote,
     * as a reader must be proven only against evidence its author looked at (story 202).
     *
     * @param  Collection<int, EvidenceRead>  $reads  what the actor read of the run
     * @param  Collection<int, SegmentRun>  $segments  the run's segments
     */
    public function hasReadEvidence(Collection $reads, Collection $segments): bool
    {
        if (! $reads->contains(fn (EvidenceRead $read) => $read->source === EvidenceSource::Message)) {
            return false;
        }

        return $segments->every(fn (SegmentRun $segment) => $this->hasReadEvidenceFor($segment, $reads));
    }

    // ----------[ Getters ]----------

    /**
     * The request's permit with this id, locked, none when the request has no such permit.
     *
     * @return Option<EvidencePermit>
     */
    public function lockedPermit(string $permitId): Option
    {
        $permit = $this->evidencePermits()->locked()->whereKey($permitId)->first();

        return Option::fromValue($permit);
    }

    /**
     * The proposal revision that replies to this revision of the request, none when no proposal replies to it.
     *
     * @return Option<RuleProposalRevision>
     */
    public function proposalRevisionReplying(int $revision): Option
    {
        $replying = $this->proposalRevisions()->numbered($revision)->first();

        return Option::fromValue($replying);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShellRequestResource
    {
        return ShellRequestResource::from($this);
    }

    /**
     * The end codes the request's sampled runs ended its operation with, from at most 500 segments.
     *
     * @return list<int>
     */
    public function sampledEndCodes(): array
    {
        $segments = $this->sampledSegments()->ofOperation($this->operation)->limit(500)->get();
        $ended = $segments->filter(static fn (SegmentRun $segment): bool => $segment->end->hasStatus());

        $endCodes = $ended->map(static fn (SegmentRun $segment): int => $segment->end_code);

        return array_values($endCodes->all());
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<NextStep, never>
     */
    protected function nextStep(): Attribute
    {
        return Accessor::get(fn () => $this->status->nextStep($this->id, $this->operation));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an approval of a request that does not wait for one.
     */
    private function assertAwaitingApproval(): void
    {
        if ($this->status !== RequestStatus::AwaitingApproval) {
            throw $this->refusal(RequestStatus::Active);
        }
    }

    /**
     * Refuses a move its present state does not allow.
     */
    private function assertMoveAllowed(RequestStatus $next): void
    {
        if (! $this->status->allows($next)) {
            throw $this->refusal($next);
        }
    }

    // ----------[ Internals ]----------

    /**
     * @throws RequestTransitionRefused
     */
    private function moveTo(RequestStatus $next): void
    {
        $this->assertMoveAllowed($next);

        $this->status = $next;
        $this->saveAndAssert();
        $this->raise(new ShellRequestStatusChanged($this->id, $next));
    }

    private function refusal(RequestStatus $next): RequestTransitionRefused
    {
        return RequestTransitionRefused::from($this->status, $next, implode('; ', $this->next_step->steps));
    }

    private function setOpenRequest(Project $project, ActorReference $actor, OpenShellRequestCommand $command): void
    {
        $this->project_id = $project->id;
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->operation = $command->operation;
        $this->binding_digest = $command->bindingDigest;
        $this->source_digest = hash('sha256', $command->line);
        $this->source_excerpt = self::resolveExcerptOf($command->line);
        $this->source_line = $command->line;
        $this->working_folder = $command->workingFolder;
        $this->pause_reason = $command->reason;
        $this->status = RequestStatus::CollectingDeclaration;
    }

    // ----------[ Queries ]----------

    /**
     * The line as a request shows it: control bytes as spaces, cut to the excerpt length.
     */
    public static function resolveExcerptOf(string $line): string
    {
        return mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/', ' ', $line), 0, self::EXCERPT_LENGTH);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withOperation(Builder $query, string $operation): void
    {
        $query->where('operation', $operation);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, RequestStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forOperation(Builder $query, string $operation, string $bindingDigest): void
    {
        $query->where('operation', $operation)->where('binding_digest', $bindingDigest);
    }

    /**
     * The newest request first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function stillOpen(Builder $query): void
    {
        $query->whereNotIn('status', [
            RequestStatus::Active->value,
            RequestStatus::Refused->value,
            RequestStatus::Cancelled->value,
        ]);
    }

    /**
     * The operation of the request with this id, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function operationOf(Builder $query, string $id): void
    {
        $query->whereKey($id)->select('operation');
    }

    /**
     * @param  Collection<int, EvidenceRead>  $reads
     */
    private function hasReadEvidenceFor(SegmentRun $segment, Collection $reads): bool
    {
        return array_all(
            $segment->recordedStreams(),
            fn (OutputStream $stream) => $this->isStreamRead($stream, $reads, $segment),
        );
    }

    /**
     * @param  Collection<int, EvidenceRead>  $reads
     */
    private function isStreamRead(OutputStream $stream, Collection $reads, SegmentRun $segment): bool
    {
        return $reads->contains(
            fn (EvidenceRead $read) => $read->segment_run_id === $segment->id
                        && $read->source === EvidenceSource::of($stream),
        );
    }

    /**
     * The evidence permits of the record.
     *
     * @return HasMany<EvidencePermit, $this>
     */
    public function evidencePermits(): HasMany
    {
        return $this->hasMany(EvidencePermit::class, 'shell_request_id');
    }

    /**
     * The permits of the samples that were taken, the newest first.
     *
     * @return HasMany<EvidencePermit, $this>
     */
    public function consumedSamplingPermitsNewestFirst(): HasMany
    {
        return $this->evidencePermits()->sampling($this)->newestConsumedFirst();
    }

    /**
     * The reader proofs of the record.
     *
     * @return HasMany<ReaderProof, $this>
     */
    public function readerProofs(): HasMany
    {
        return $this->hasMany(ReaderProof::class, 'shell_request_id');
    }

    /**
     * The reader revisions of the record.
     *
     * @return HasMany<ReaderRevision, $this>
     */
    public function readerRevisions(): HasMany
    {
        return $this->hasMany(ReaderRevision::class, 'shell_request_id');
    }

    /**
     * The rule proposal that answers the request: an author proposes one per request.
     *
     * @return HasOne<RuleProposal, $this>
     */
    public function ruleProposal(): HasOne
    {
        return $this->hasOne(RuleProposal::class, 'shell_request_id');
    }

    /**
     * The rule proposals of the record.
     *
     * @return HasMany<RuleProposal, $this>
     */
    public function ruleProposals(): HasMany
    {
        return $this->hasMany(RuleProposal::class, 'shell_request_id');
    }

    /**
     * The segments of the runs the request's evidence permits sampled.
     *
     * @return HasManyThrough<SegmentRun, EvidencePermit, $this>
     */
    public function sampledSegments(): HasManyThrough
    {
        return $this->hasManyThrough(
            SegmentRun::class,
            EvidencePermit::class,
            'shell_request_id',
            'process_run_id',
            'id',
            'process_run_id',
        );
    }

    /**
     * The revisions of the rule proposals that reply to the request.
     *
     * @return HasManyThrough<RuleProposalRevision, RuleProposal, $this>
     */
    public function proposalRevisions(): HasManyThrough
    {
        return $this->hasManyThrough(RuleProposalRevision::class, RuleProposal::class, 'shell_request_id', 'rule_proposal_id');
    }

    private function hasPendingDeclaration(RuleProposal $proposal): bool
    {
        return $this->status === RequestStatus::CollectingDeclaration && $proposal->status === ProposalStatus::Pending;
    }
}
