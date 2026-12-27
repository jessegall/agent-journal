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
use Domain\Integrations\Support\KeyDetailsFinder;
use Generator;

#[Handles(RenewIntegrationAccountCommand::class)]
final readonly class RenewIntegrationAccountHandler extends CommandHandler
{
    public function __construct(
        private IntegrationClient $client,
        private SecretStorage $secrets,
        private KeyDetailsFinder $keys,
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
        $service = $account->takingToken($data);
        $identity = $this->client->identityOf($service, $data->token);
        $owner = $account->secretOwnerFor($identity);
        $details = $this->keys->detailsOf($service->key, $service->host, $data->token);
        $reference = $this->secrets->seal($data->token, $owner);
        $sealed = new SealedIntegrationToken($identity, $reference, $details);

        yield new EraseAccountToken($account->renew($data, $sealed));

        return $account;
    }
}
