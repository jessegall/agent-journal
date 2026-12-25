<?php

declare(strict_types=1);

namespace Domain\Secrets\Commands\DeleteSecretsOfUser;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Secrets\Jobs\EraseSecretValue;
use Domain\Secrets\Models\Secret;
use Generator;

#[Handles(DeleteSecretsOfUserCommand::class)]
final readonly class DeleteSecretsOfUserHandler extends CommandHandler
{
    /**
     * Deletes each secret and erases its value.
     *
     * @param  DeleteSecretsOfUserCommand  $command
     * @return Generator<mixed, EraseSecretValue, mixed, null>
     */
    public function handle(DeleteSecretsOfUserCommand $command): Generator
    {
        foreach (Secret::query()->forActorId($command->ownerActorId)->get() as $secret) {
            $secret->removeWithOwner();

            yield new EraseSecretValue($secret->reference);
        }

        return null;
    }
}
