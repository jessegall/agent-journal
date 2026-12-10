<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Exceptions\RevisionImmutable;
use App\Deprecated\Processes\Models\ReaderProof;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Data\RuleExample;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\ProposedRule;
use App\Deprecated\Shell\Models\Concerns\Api\RuleProposalRevisionRelationApi;
use App\Deprecated\Shell\Resources\RuleProposalRevisionResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\LaravelData\DataCollection;
use App\Deprecated\Shell\Models\RuleProposal;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\Shell\Models\ShellRequest;

/**
 * @property string $id
 * @property string $rule_proposal_id
 * @property int $revision
 * @property ShellRule $payload
 * @property string $evidence
 * @property DataCollection<int, RuleExample> $examples
 * @property string $author_type
 * @property string $author_id
 * @property CarbonImmutable $created_at
 * @property-read RuleProposal $proposal
 * @property-read ProposedRule $proposed_rule
 * @property-read Collection<int, ReaderProof> $readerProofs
 * @property-read int|null $reader_proofs_count
 * @property-read RecordMetadata $record_metadata
 * @property-read RuleRevision|null $ruleRevision
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class RuleProposalRevision extends JournalModel
{
    use Linkable;
    use RuleProposalRevisionRelationApi;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'payload' => ShellRule::class,
            'examples' => DataCollection::class.':'.RuleExample::class,
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $revision) => $revision->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * The proposal's next revision of the proposed rule, by its author.
     */
    public static function create(RuleProposal $proposal, ProposedRule $proposed, ActorReference $author): self
    {
        $ruleProposalRevision = new self();
        $ruleProposalRevision->setRevision($proposal, $proposed, $author);
        $ruleProposalRevision->save();

        return $ruleProposalRevision;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): RuleProposalRevisionResource
    {
        return RuleProposalRevisionResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<ProposedRule, never>
     */
    protected function proposedRule(): Attribute
    {
        return Accessor::get(fn () => new ProposedRule($this->payload, $this->evidence, $this->examples->items()));
    }

    // ----------[ Relations ]----------

    /**
     * The rule revision the approval of this proposal revision made.
     *
     * @return HasOne<RuleRevision, $this>
     */
    public function ruleRevision(): HasOne
    {
        return $this->hasOne(RuleRevision::class, 'rule_proposal_revision_id');
    }

    /**
     * @return BelongsTo<RuleProposal, $this>
     */
    public function proposal(): BelongsTo
    {
        return $this->belongsTo(RuleProposal::class, 'rule_proposal_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses every edit: a revision stays as it was written.
     *
     * @throws RevisionImmutable
     */
    private function assertUnedited(): never
    {
        throw RevisionImmutable::proposal($this->id);
    }

    // ----------[ Internals ]----------

    private function setRevision(RuleProposal $proposal, ProposedRule $proposed, ActorReference $author): void
    {
        $this->rule_proposal_id = $proposal->id;
        $this->revision = $proposal->current_revision + 1;
        $this->payload = $proposed->rule;
        $this->evidence = $proposed->evidence;
        $this->examples = RuleExample::collect($proposed->examples, DataCollection::class);
        $this->author_type = $author->type;
        $this->author_id = $author->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The revision of the proposal that answers the request.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function replying(Builder $query, ShellRequest $request, int $revision): void
    {
        $query->whereRelation('proposal', 'shell_request_id', $request->id)->where('revision', $revision);
    }

    /**
     * The revision of the given number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function numbered(Builder $query, int $revision): void
    {
        $query->where('revision', $revision);
    }

    /**
     * The revisions, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestRevisionFirst(Builder $query): void
    {
        $query->orderByDesc('revision');
    }

    /**
     * The reader proofs of the record.
     *
     * @return HasMany<ReaderProof, $this>
     */
    public function readerProofs(): HasMany
    {
        return $this->hasMany(ReaderProof::class, 'rule_proposal_revision_id');
    }
}
