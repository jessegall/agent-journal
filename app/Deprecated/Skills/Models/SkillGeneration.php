<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Data\GeneratedSkillData;
use App\Deprecated\Skills\Dtos\GenerationReport;
use App\Deprecated\Skills\Enums\GenerationStatus;
use App\Deprecated\Skills\Events\SkillGenerationRetired;
use App\Deprecated\Skills\Exceptions\SkillGenerationImmutable;
use App\Deprecated\Skills\Models\Concerns\Api\SkillGenerationRelationApi;
use App\Deprecated\Skills\Resources\SkillGenerationResource;
use App\Deprecated\Support\Concerns\OrdersById;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $catalogue_digest
 * @property string $registration_digest
 * @property DataCollection<int, GeneratedSkillData> $entries
 * @property GenerationStatus $status
 * @property string|null $error_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, AgentSession> $agentSessions
 * @property-read int|null $agent_sessions_count
 * @property-read RecordMetadata $record_metadata
 * @property-read GenerationReport $report
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SkillGeneration extends JournalModel implements RootModel
{
    use Linkable;
    use OrdersById;
    use SkillGenerationRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entries' => DataCollection::class.':'.GeneratedSkillData::class,
            'status' => GenerationStatus::class,
        ];
    }

    protected static function booted(): void
    {
        self::updating(fn (self $generation) => $generation->assertContentUnedited());
    }

    // ----------[ Constructors ]----------

    /**
     * The generation one refresh made: Ready with the catalogue's digest and its definitions, or Failed with the
     * reason, an empty digest and no definitions; a Ready one has no error.
     *
     * @param  list<GeneratedSkillData>  $definitions
     */
    public static function create(
        string $registrationDigest,
        GenerationStatus $status,
        string $catalogueDigest,
        array $definitions,
        string|null $errorReason = null,
    ): self {
        $skillGeneration = new self();
        $skillGeneration->catalogue_digest = $catalogueDigest;
        $skillGeneration->registration_digest = $registrationDigest;
        $skillGeneration->entries = GeneratedSkillData::collect($definitions, DataCollection::class);
        $skillGeneration->status = $status;
        $skillGeneration->error_reason = $errorReason;
        $skillGeneration->saveAndAssert();

        return $skillGeneration;
    }

    // ----------[ Mutations ]----------

    /**
     * The generation of skills is retired; a newer one serves in its place.
     */
    public function retire(): void
    {
        $this->status = GenerationStatus::Retired;
        $this->saveAndAssert();
        $this->raise(new SkillGenerationRetired($this->id));
    }

    /**
     * The entry of this key, or null when the generation holds none.
     */
    public function entry(string $key): GeneratedSkillData|null
    {
        foreach ($this->entries as $entry) {
            if ($this->hasSkillKey($entry, $key)) {
                return $entry;
            }
        }

        return null;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillGenerationResource
    {
        return SkillGenerationResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<GenerationReport, never>
     */
    protected function report(): Attribute
    {
        return Accessor::get(
            fn () => new GenerationReport($this->id, $this->status, $this->catalogue_digest, $this->error_reason),
        );
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<AgentSession, $this>
     */
    public function agentSessions(): HasMany
    {
        return $this->hasMany(AgentSession::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an edit of a generation's entries or digests: what a generation holds stays as it was written.
     *
     * @throws SkillGenerationImmutable
     */
    private function assertContentUnedited(): void
    {
        if ($this->isDirty(['entries', 'catalogue_digest', 'registration_digest'])) {
            throw SkillGenerationImmutable::for($this->id);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inState(Builder $query, GenerationStatus $status): void
    {
        $query->where('status', $status->value);
    }

    private function hasSkillKey(mixed $entry, string $key): bool
    {
        return $entry->key === $key;
    }
}
