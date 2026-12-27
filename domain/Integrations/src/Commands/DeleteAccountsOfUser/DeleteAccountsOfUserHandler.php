<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteAccountsOfUser;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;

#[Handles(DeleteAccountsOfUserCommand::class)]
final readonly class DeleteAccountsOfUserHandler extends CommandHandler
{
    /**
     * Deletes each account and erases the token it held.
     *
     * @param  DeleteAccountsOfUserCommand  $command
     * @return Generator<mixed, EraseAccountToken>
     */
    public function handle(DeleteAccountsOfUserCommand $command): Generator
    {
        foreach (IntegrationAccount::query()->forOwners([$command->ownerActorId])->get() as $account) {

            $account->delete();

            foreach ($account->secret_reference as $reference) {
                yield new EraseAccountToken($reference);
            }
        }
    }
}
