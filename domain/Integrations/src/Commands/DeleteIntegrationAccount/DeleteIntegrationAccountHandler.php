<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\DeleteIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(DeleteIntegrationAccountCommand::class)]
final readonly class DeleteIntegrationAccountHandler extends CommandHandler
{
    /**
     * Deletes the account, and erases the token it held, when it held one.
     *
     * @param  IntegrationAccount  $account
     * @return iterable<EraseAccountToken>
     */
    public function handle(IntegrationAccount $account): iterable
    {
        $account->delete();

        foreach ($account->secret_ref as $reference) {
            yield new EraseAccountToken($reference);
        }
    }
}
