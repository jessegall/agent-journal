<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\FindsForUpdate;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Data\RuleReference;
use App\Deprecated\Shell\Data\RuleScope;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Enums\ProposalStatus;
use App\Deprecated\Shell\Events\RuleProposalAdopted;
use App\Deprecated\Shell\Events\RuleProposalApproved;
use App\Deprecated\Shell\Events\RuleProposalCancelled;
use App\Deprecated\Shell\Events\RuleProposalRefusedByOwner;
use App\Deprecated\Shell\Exceptions\RuleProposalRefused;
use App\Deprecated\Shell\Models\Concerns\Api\RuleProposalRelationApi;
use App\Deprecated\Shell\Resources\RuleProposalResource;
use App\Deprecated\Shell\Support\Casts\RuleScopeCast;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Shell\Models\RuleProposalRevision;

/**
 * @property string $id
 * @property string $project_id
 * @property string $scope_type
 * @property string $scope_owner
 * @property string $scope_version
 * @property string|null $shell_request_id
 * @property string $program
 * @property string $operation
 * @property ProposalStatus $status
 * @property string $author_type
 * @property string $author_id
 * @property string $request_id
 * @property string $payload_digest
 * @property DataCollection<int, RuleReference> $replaces
 * @property int $current_revision
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property RuleScope $scope
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, RuleProposalRevision> $revisions
 * @property-read int|null $revisions_count
 * @property-read ShellRequest|null $shellRequest
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class RuleProposal extends JournalModel implements ProjectOwned, RootModel
{
    use FindsForUpdate;
    use Linkable;
    use ProjectMembership;
    use RuleProposalRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => RuleScopeCast::class,
            'status' => ProposalStatus::class,
            'replaces' => DataCollection::class.':'.RuleReference::class,
            'current_revision' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new proposal of the author's request id in the project, as a draft; the caller opens it only when the request
     * id proposed nothing yet.
     */
    public static function create(
        Project $project,
        ActorReference $author,
        string $requestId,
        ProposedRule $proposed,
        ShellRequest|null $replies = null,
    ): self {
        $proposal = new self();
        $proposal->setDraft($project, $author, $requestId, $proposed, $replies);
        $proposal->saveAndAssert();

        return $proposal;
    }

    // ----------[ Mutations ]----------

    /**
     * The proposal is taken back; it stays readable as history.
     *
     * @throws RuleProposalRefused
     */
    public function cancelEdition(): void
    {
        $this->assertAcceptsRevision();

        $this->status = ProposalStatus::Cancelled;
        $this->saveAndAssert();
        $this->raise(new RuleProposalCancelled($this->id));
    }

    /**
     * Makes the revision just written the proposal's current one, with the rule's program and state: the proposal
     * waits for review once a revision is complete and stays a draft until then.
     */
    public function adopt(RuleProposalRevision $revision, ProposedRule $proposed): void
    {
        $this->program = $proposed->rule->programFamily();
        $this->operation = $proposed->rule->operation();
        $this->replaces = RuleReference::collect($proposed->rule->replaces, DataCollection::class);
        $this->current_revision = $revision->revision;
        $this->status = $proposed->isComplete() ? ProposalStatus::Pending : ProposalStatus::Draft;
        $this->saveAndAssert();
        $this->raise(new RuleProposalAdopted($this->id));
    }

    /**
     * The owner approved the current revision; the proposal is ended.
     *
     * @throws RuleProposalRefused
     */
    public function approve(): void
    {
        $this->end(ProposalStatus::Approved);
        $this->raise(new RuleProposalApproved($this->id));
    }

    /**
     * The proposal is refused and never becomes a rule.
     *
     * @throws RuleProposalRefused
     */
    public function markRefused(): void
    {
        $this->end(ProposalStatus::Refused);
        $this->raise(new RuleProposalRefusedByOwner($this->id));
    }

    // ----------[ Predicates ]----------

    public function isAuthoredBy(ActorReference $actor): bool
    {
        return $this->author_type === $actor->type && $this->author_id === $actor->id;
    }

    // ----------[ Getters ]----------

    /**
     * The number the next approved revision of this rule takes in the proposal's project.
     */
    public function nextRuleRevisionNumber(ShellRule $rule): int
    {
        return (int) $this->project->ruleRevisions()->ofRule($rule->scope, $rule->id)->max('revision') + 1;
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RuleProposalResource
    {
        return RuleProposalResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ShellRequest, $this>
     */
    public function shellRequest(): BelongsTo
    {
        return $this->belongsTo(ShellRequest::class);
    }

    /**
     * @return HasMany<RuleProposalRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(RuleProposalRevision::class);
    }

    // ----------[ Asserts ]----------

    /** @phpstan-assert !null $this->shellRequest */
    public function assertHasShellRequest(): void
    {
        $this->assertRelatedRecord('shellRequest', ShellRequest::class);
    }

    /**
     * Refuses a revision made against a revision that is no longer current.
     *
     * @throws RuleProposalRefused
     */
    public function assertRevisableAt(int $expectedRevision): void
    {
        if ($this->hasChangedRevision($expectedRevision)) {
            throw RuleProposalRefused::stale($this->id, $expectedRevision, $this->current_revision);
        }
    }

    /**
     * Refuses a revision once the proposal ended.
     *
     * @throws RuleProposalRefused
     */
    public function assertAcceptsRevision(): void
    {
        if (! $this->status->canAcceptRevision()) {
            throw RuleProposalRefused::ended($this->id, $this->status);
        }
    }

    /**
     * @throws RuleProposalRefused
     */
    public function assertReviewable(int $expectedRevision): void
    {
        if ($this->status !== ProposalStatus::Pending) {
            throw RuleProposalRefused::notPending($this->id, $this->status);
        }

        if ($this->hasChangedRevision($expectedRevision)) {
            throw RuleProposalRefused::stale($this->id, $expectedRevision, $this->current_revision);
        }
    }

    /**
     * Refuses a request key used again for another proposal.
     *
     * @throws RuleProposalRefused
     */
    public function assertSameRequest(ProposedRule $proposed): void
    {
        if ($this->hasChangedPayload($proposed)) {
            throw RuleProposalRefused::requestReused($this->request_id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * @throws RuleProposalRefused
     */
    private function end(ProposalStatus $status): void
    {
        $this->assertAcceptsRevision();

        $this->status = $status;
        $this->save();
    }

    private function setDraft(
        Project $project,
        ActorReference $author,
        string $requestId,
        ProposedRule $proposed,
        ShellRequest|null $replies = null,
    ): void {
        $this->project_id = $project->id;
        $this->scope = $proposed->rule->scope;
        $this->shell_request_id = $replies?->id;
        $this->program = $proposed->rule->programFamily();
        $this->operation = $proposed->rule->operation();
        $this->status = ProposalStatus::Draft;
        $this->author_type = $author->type;
        $this->author_id = $author->id;
        $this->request_id = $requestId;
        $this->payload_digest = $proposed->digest();
        $this->replaces = RuleReference::collect($proposed->rule->replaces, DataCollection::class);
        $this->current_revision = 0;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function requestedBy(Builder $query, ActorReference $author, string $requestId): void
    {
        $query->where('author_type', $author->type)
            ->where('author_id', $author->id)
            ->where('request_id', $requestId);
    }

    /**
     * The proposal this author's request made in the project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function requestedInProject(
        Builder $query,
        string $projectId,
        ActorReference $author,
        string $requestId,
    ): void {
        $query->inProject($projectId)->requestedBy($author, $requestId);
    }

    /**
     * The rows of the given command request.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofShellRequest(Builder $query, string $requestId): void
    {
        $query->where('shell_request_id', $requestId);
    }

    /**
     * The rows of any of the given states.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, ProposalStatus>|Builder<covariant Model>|Closure  $states
     */
    #[Scope]
    protected function withAnyState(Builder $query, array|Builder|Closure $states): void
    {
        $query->whereIn('status', $states);
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    private function hasChangedRevision(int $expectedRevision): bool
    {
        return $expectedRevision !== $this->current_revision;
    }

    private function hasChangedPayload(ProposedRule $proposed): bool
    {
        return $this->payload_digest !== $proposed->digest();
    }
}
