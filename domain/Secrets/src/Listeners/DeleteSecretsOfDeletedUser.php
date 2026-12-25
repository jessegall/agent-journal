<?php

declare(strict_types=1);

namespace Domain\Secrets\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\Secrets\Commands\DeleteSecretsOfUser\DeleteSecretsOfUserCommand;

/**
 * Deletes the secrets of a deleted user, also those shared with a profile, as nobody else may use them.
 */
final readonly class DeleteSecretsOfDeletedUser
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Leaves no secret of who was deleted.
     */
    public function handle(ActorLeft $left): void
    {
        $this->commands->dispatch(new DeleteSecretsOfUserCommand($left->actorId));
    }
}
