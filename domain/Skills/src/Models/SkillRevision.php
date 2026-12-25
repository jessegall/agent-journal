<?php

declare(strict_types=1);

namespace Domain\Skills\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HoldsTextVersion;
use App\Engine\Domains\Contracts\TextRevision;
use Domain\Skills\Models\Concerns\Api\SkillRevisionRelationApi;
use Domain\Skills\Resources\SkillRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One saved version of the text of a skill.
 *
 * @property string $id
 * @property string $skill_id
 * @property int $number
 * @property string $actor_id
 * @property string $name
 * @property string $body
 * @property string $description
 * @property Carbon $created_at
 * @property-read \Domain\Skills\Models\Skill $root
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('skill_revisions')]
final class SkillRevision extends ChildModel implements TextRevision
{
    use BelongsToOneActor;
    use HoldsTextVersion;
    use SkillRevisionRelationApi;

    /**
     * A version is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * The text as it is now, numbered one past the last version. Made only by its skill.
     */
    public static function create(Skill $skill, Actor $actor): self
    {
        $revision = new self();

        $revision->setActor($actor);
        $revision->setSkill($skill);

        $revision->keepTextOf($skill);

        return $revision;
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
    public function asResource(): SkillRevisionResource
    {
        return SkillRevisionResource::from($this);
    }
}
