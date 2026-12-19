<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Skills\Models\Concerns\Api\SkillReaderRelationApi;
use Domain\Skills\Resources\SkillReaderResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor who has read a skill.
 *
 * @property string $id
 * @property string $skill_id
 * @property string $actor_id
 * @property Carbon $read_at
 * @property-read Skill $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('skill_readers')]
final class SkillReader extends ChildModel
{
    use BelongsToOneActor;
    use SkillReaderRelationApi;

    /**
     * The created at.
     */
    public const string CREATED_AT = 'read_at';

    /**
     * The updated at.
     */
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * Made only by its skill.
     */
    public static function create(Skill $skill, Actor $actor): self
    {
        $reader = new self();

        $reader->setActor($actor);

        $reader->setSkill($skill);

        $reader->save();

        return $reader;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Skill, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Skill::class, 'skill_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SkillReaderResource
    {
        return SkillReaderResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the reads of the actor.
     *
     * @param  Builder<self>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function forActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->actorId());
    }
}
