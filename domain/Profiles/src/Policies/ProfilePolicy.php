<?php

declare(strict_types=1);

namespace Domain\Profiles\Policies;

use App\Authorization\OwnedRecordPolicy;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Profiles\Models\Profile;
use Illuminate\Auth\Access\Response;
use Override;

/**
 * A profile belongs to the actor that made it, while every agent works with it. The model itself refuses every change
 * of one the journal ships.
 */
final readonly class ProfilePolicy extends OwnedRecordPolicy
{
    /**
     * Whether the actor may change the profile; an agent never changes one of an agent above it, as that is what it may
     * do itself.
     */
    #[Override]
    public function update(Actor $actor, RootModel $record): Response
    {
        if ($record instanceof Profile && $record->isShipped()) {
            return Response::allow();
        }

        return $this->decide($actor, $record);
    }

    /**
     * Whether the actor may request an address for the profile: an agent that works by it, and who may change it.
     */
    public function use(Actor $actor, Profile $profile): Response
    {
        if (Profile::query()->forAgent($actor->actorId())->whereKey($profile->id)->exists()) {
            return Response::allow();
        }

        return $this->update($actor, $profile);
    }
}
