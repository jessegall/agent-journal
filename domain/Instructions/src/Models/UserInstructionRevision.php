<?php

declare(strict_types=1);

namespace Domain\Instructions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\HoldsTextVersion;
use App\Engine\Domains\Contracts\TextRevision;
use Domain\Instructions\Models\Concerns\Api\UserInstructionRevisionRelationApi;
use Domain\Instructions\Resources\UserInstructionRevisionResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One saved version of the text of an instruction.
 *
 * @property string $id
 * @property string $user_instruction_id
 * @property int $number
 * @property string $actor_id
 * @property string $name
 * @property string $body
 * @property Carbon $created_at
 * @property-read \Domain\Instructions\Models\UserInstruction $root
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
#[Table('user_instruction_revisions')]
final class UserInstructionRevision extends ChildModel implements TextRevision
{
    use BelongsToOneActor;
    use HoldsTextVersion;
    use UserInstructionRevisionRelationApi;

    /**
     * A version is written once, so it has no time of change.
     */
    public const string|null UPDATED_AT = null;

    // ----------[ Constructors ]----------

    /**
     * The text as it is now, numbered one past the last version. Made only by its instruction.
     */
    public static function create(UserInstruction $instruction, Actor $actor): self
    {
        $revision = new self();

        $revision->setActor($actor);
        $revision->setUserInstruction($instruction);

        $revision->keepTextOf($instruction);

        return $revision;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<UserInstruction, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(UserInstruction::class, 'user_instruction_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UserInstructionRevisionResource
    {
        return UserInstructionRevisionResource::from($this);
    }
}
