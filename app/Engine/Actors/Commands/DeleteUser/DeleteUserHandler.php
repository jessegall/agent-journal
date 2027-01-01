<?php

declare(strict_types=1);

namespace App\Engine\Actors\Commands\DeleteUser;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\Enums\SharedLinkEndReason;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Models\User;

#[Handles(DeleteUserCommand::class)]
final readonly class DeleteUserHandler extends CommandHandler
{
    /**
     * Deletes the user, and ends the public links they issued.
     */
    public function handle(DeleteUserCommand $command, Actor $actor): null
    {
        $user = User::query()->findOrFail($command->userId);

        $leaving = $user->actorId();

        $user->deleteBy(User::ofActor($actor));

        SharedLink::endAll(SharedLink::query()->issuedBy($leaving), SharedLinkEndReason::AccountGone);

        SharedCopy::dropReviewsOf(SharedCopy::query()->where('owner_actor_id', $leaving));

        return null;
    }
}
