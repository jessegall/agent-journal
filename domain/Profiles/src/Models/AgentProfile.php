<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Profiles\Resources\AgentProfileResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The profile an agent works by. An agent has one at most.
 *
 * @property string $id
 * @property string $profile_id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Profile $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('agent_profiles')]
final class AgentProfile extends ChildModel
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * Made only by its profile.
     */
    public static function create(Profile $profile, Actor $actor): self
    {
        $agentProfile = new self();

        $agentProfile->profile_id = $profile->id;
        $agentProfile->actor_id = $actor->getKey();

        $agentProfile->save();

        return $agentProfile;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentProfileResource
    {
        return AgentProfileResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Profile, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'profile_id');
    }
}
