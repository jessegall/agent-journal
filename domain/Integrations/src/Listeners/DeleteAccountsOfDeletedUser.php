<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\Integrations\Commands\DeleteAccountsOfUser\DeleteAccountsOfUserCommand;

/**
 * Deletes the accounts of a deleted user with their sign-ins, as nobody else may use them.
 */
final readonly class DeleteAccountsOfDeletedUser
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Leaves no account of who was deleted.
     */
    public function handle(ActorLeft $left): void
    {
        $this->commands->dispatch(new DeleteAccountsOfUserCommand($left->actorId));
    }
}
