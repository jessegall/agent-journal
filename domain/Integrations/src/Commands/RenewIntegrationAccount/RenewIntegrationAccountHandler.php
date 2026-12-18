<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationClient;
use Generator;

#[Handles(RenewIntegrationAccountCommand::class)]
final readonly class RenewIntegrationAccountHandler extends CommandHandler
{
    public function __construct(
        private IntegrationClient $client,
        private SecretStorage $secrets,
    ) {}

    /**
     * Reads from the service who the token belongs to, seals it only when that is the account's own identity, approves
     * the account's reads with it and erases the token it held before.
     *
     * @param  IntegrationAccount  $account
     * @param  RenewIntegrationAccountData  $data
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(IntegrationAccount $account, RenewIntegrationAccountData $data): Generator
    {
        $service = $account->awaitingApproval($data);
        $identity = $this->client->identityOf($service, $data->token);
        $owner = $account->secretOwnerFor($identity);
        $reference = $this->secrets->seal($data->token, $owner);
        $sealed = SealedIntegrationToken::from(['identity' => $identity, 'reference' => $reference]);

        yield new EraseAccountToken($account->renew($data, $sealed));

        return $account;
    }
}
