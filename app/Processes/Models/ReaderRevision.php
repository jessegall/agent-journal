<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Support\Eloquent\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Processes\Exceptions\RevisionImmutable;
use App\Processes\Resources\ReaderRevisionResource;
use App\Projects\Contracts\ProjectOwned;
use App\Shell\Data\ReaderDefinition;
use App\Shell\Models\ShellRequest;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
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
 * @property-read ShellRequest $shellRequest
 * @property-read Collection<int, ReaderProof> $proofs
 * @property-read int|null $proofs_count
 *
 * @mixin \Eloquent
 */
final class ReaderRevision extends JournalModel implements ProjectOwned
{
    use Linkable;
    use ProjectMembership;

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

    // ----------[ Transformers ]----------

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

    /** @return Attribute<ActorReference, never> */
    protected function actor(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->actor_type, $this->actor_id));
    }
}
