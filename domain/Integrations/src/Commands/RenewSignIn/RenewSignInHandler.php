<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewSignIn;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;

#[Handles(RenewSignInCommand::class)]
final readonly class RenewSignInHandler extends CommandHandler
{
    /**
     * Gives the account the renewed sign-in and erases the one it was renewed from.
     *
     * @param  IntegrationAccount  $account
     * @param  RenewSignInData  $data
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(IntegrationAccount $account, RenewSignInData $data): Generator
    {
        $account->renewSignIn($data);

        yield new EraseAccountToken($data->previousReference);

        return $account;
    }
}
