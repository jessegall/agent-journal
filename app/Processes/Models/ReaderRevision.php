<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Models\Support\Project\ProjectMembership;
use App\Processes\Dtos\ReaderRequest;
use App\Processes\Exceptions\RevisionImmutable;
use App\Processes\Models\Concerns\Api\ReaderRevisionRelationApi;
use App\Processes\Models\Concerns\HasReaderRequest;
use App\Processes\Resources\ReaderRevisionResource;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Models\Project;
use App\Records\RecordMetadata;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Models\ShellRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $project_id
 * @property string $shell_request_id
 * @property int $declaration_revision
 * @property string $operation
 * @property string $contract_label
 * @property ReaderDefinition $definition
 * @property string $actor_type
 * @property string $actor_id
 * @property CarbonImmutable $created_at
 * @property-read ActorReference $actor
 * @property-read Collection<int, OutputAssessment> $outputAssessments
 * @property-read int|null $output_assessments_count
 * @property-read Project $project
 * @property-read Collection<int, ReaderProof> $proofs
 * @property-read int|null $proofs_count
 * @property-read Collection<int, ReaderPosition> $readerPositions
 * @property-read int|null $reader_positions_count
 * @property-read ReaderRequest $reader_request
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 * @property-read ShellRequest $shellRequest
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ReaderRevision extends JournalModel implements ProjectOwned
{
    use HasReaderRequest;
    use Linkable;
    use ProjectMembership;
    use ReaderRevisionRelationApi;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'definition' => ReaderDefinition::class,
            'declaration_revision' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $revision) => $revision->assertUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * A draft reader for the request's operation, written for one declaration revision and its output contract.
     */
    public static function create(
        ShellRequest $request,
        int $declarationRevision,
        string $contractLabel,
        ReaderDefinition $definition,
        ActorReference $author,
    ): self {
        $readerRevision = new self();
        $readerRevision->setDefinition($request, $declarationRevision, $contractLabel, $definition, $author);
        $readerRevision->save();

        return $readerRevision;
    }

    public function isProven(): bool
    {
        return $this->proofs()->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ReaderRevisionResource
    {
        return ReaderRevisionResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ReaderProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(ReaderProof::class);
    }

    /**
     * @return BelongsTo<ShellRequest, $this>
     */
    public function shellRequest(): BelongsTo
    {
        return $this->belongsTo(ShellRequest::class);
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
        throw RevisionImmutable::reader($this->id);
    }

    // ----------[ Internals ]----------

    private function setDefinition(
        ShellRequest $request,
        int $declarationRevision,
        string $contractLabel,
        ReaderDefinition $definition,
        ActorReference $author,
    ): void {
        $this->project_id = $request->project_id;
        $this->shell_request_id = $request->id;
        $this->declaration_revision = $declarationRevision;
        $this->operation = $request->operation;
        $this->contract_label = $contractLabel;
        $this->definition = $definition;
        $this->actor_type = $author->type;
        $this->actor_id = $author->id;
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
     * The output assessments of the record.
     *
     * @return HasMany<OutputAssessment, $this>
     */
    public function outputAssessments(): HasMany
    {
        return $this->hasMany(OutputAssessment::class, 'reader_revision_id');
    }

    /**
     * The reader positions of the record.
     *
     * @return HasMany<ReaderPosition, $this>
     */
    public function readerPositions(): HasMany
    {
        return $this->hasMany(ReaderPosition::class, 'reader_revision_id');
    }

    /**
     * The result receipts of the record.
     *
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'reader_revision_id');
    }
}
