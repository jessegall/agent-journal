<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Data\ProvenBranch;
use App\Deprecated\Processes\Dtos\ReaderRequest;
use App\Deprecated\Processes\Exceptions\RevisionImmutable;
use App\Deprecated\Processes\Models\Concerns\HasReaderRequest;
use App\Deprecated\Processes\Resources\ReaderProofResource;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Models\RuleProposalRevision;
use App\Deprecated\Shell\Models\ShellRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Processes\Models\ReaderRevision;

/**
 * @property string $id
 * @property string $project_id
 * @property string $shell_request_id
 * @property string $reader_revision_id
 * @property string $rule_proposal_revision_id
 * @property DataCollection<int, ProvenBranch> $proven_branches
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $created_at
 * @property-read ActorReference $actor
 * @property-read Project $project
 * @property-read RuleProposalRevision $proposalRevision
 * @property-read ReaderRequest $reader_request
 * @property-read ReaderRevision $readerRevision
 * @property-read RecordMetadata $record_metadata
 * @property-read ShellRequest $shellRequest
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ReaderProof extends JournalModel implements ProjectOwned
{
    use HasReaderRequest;
    use Linkable;
    use ProjectMembership;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['proven_branches' => DataCollection::class.':'.ProvenBranch::class];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $proof) => $proof->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * @param  list<ProvenBranch>  $branches
     */
    public static function create(
        ReaderRevision $reader,
        RuleProposalRevision $declaration,
        array $branches,
        ActorReference $prover,
    ): self {
        $readerProof = new self();
        $readerProof->setProof($reader, $declaration, $branches, $prover);
        $readerProof->save();

        return $readerProof;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReaderProofResource
    {
        return ReaderProofResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The proposal revision the proof was made for.
     *
     * @return BelongsTo<RuleProposalRevision, $this>
     */
    public function proposalRevision(): BelongsTo
    {
        return $this->belongsTo(RuleProposalRevision::class, 'rule_proposal_revision_id');
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: it stays as it was written.
     *
     * @throws RevisionImmutable
     */
    private function assertUnedited(): never
    {
        throw RevisionImmutable::proof($this->id);
    }

    // ----------[ Internals ]----------

    /** @param list<ProvenBranch> $branches */
    private function setProof(
        ReaderRevision $reader,
        RuleProposalRevision $declaration,
        array $branches,
        ActorReference $prover,
    ): void {
        $this->project_id = $reader->project_id;
        $this->shell_request_id = $reader->shell_request_id;
        $this->reader_revision_id = $reader->id;
        $this->rule_proposal_revision_id = $declaration->id;
        $this->proven_branches = ProvenBranch::collect($branches, DataCollection::class);
        $this->actor_type = $prover->type;
        $this->actor_id = $prover->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The rows of the given reader revision.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofReaderRevision(Builder $query, string $revisionId): void
    {
        $query->where('reader_revision_id', $revisionId);
    }

    /**
     * The reader revision the record belongs to.
     *
     * @return BelongsTo<ReaderRevision, $this>
     */
    public function readerRevision(): BelongsTo
    {
        return $this->belongsTo(ReaderRevision::class, 'reader_revision_id');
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
}
