<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasActorColumns;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Skills\Resources\SkillRequestResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Skills\Models\SkillRevision;
use App\Deprecated\Skills\Models\Skill;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $request_id
 * @property string $input_digest
 * @property string $skill_id
 * @property string $skill_revision_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SkillRevision $revision
 * @property-read Skill $skill
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SkillRequest extends JournalModel implements RootModel
{
    use HasActorColumns;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
        ];
    }

    // ----------[ Constructors ]----------

    public static function create(
        ActorReference $actor,
        string $requestId,
        string $inputDigest,
        SkillRevision $revision,
    ): self {
        $skillRequest = new self();
        $skillRequest->prepare($actor, $requestId, $inputDigest, $revision);
        $skillRequest->save();

        return $skillRequest;
    }

    // ----------[ Predicates ]----------

    public function hasInputDigest(string $digest): bool
    {
        return hash_equals($this->input_digest, $digest);
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SkillRequestResource
    {
        return SkillRequestResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The revision the request wrote.
     *
     * @return BelongsTo<SkillRevision, $this>
     */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(SkillRevision::class, 'skill_revision_id');
    }

    // ----------[ Internals ]----------

    private function prepare(
        ActorReference $actor,
        string $requestId,
        string $inputDigest,
        SkillRevision $revision,
    ): void {
        $this->actor_type = $actor->type;
        $this->actor_id = $actor->id;
        $this->request_id = $requestId;
        $this->input_digest = $inputDigest;
        $this->skill_id = $revision->skill_id;
        $this->skill_revision_id = $revision->id;
    }

    // ----------[ Scopes ]----------

    /**
     * The request made under that request id.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofRequest(Builder $query, string $requestId): void
    {
        $query->where('request_id', $requestId);
    }

    /**
     * The skill the record belongs to.
     *
     * @return BelongsTo<Skill, $this>
     */
    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_id');
    }
}
