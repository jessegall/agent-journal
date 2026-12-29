<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewIntegrationAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationClient;
use Domain\Integrations\Support\KeyDetailsFinder;
use Generator;
use Override;

/**
 * @implements StagesData<RenewIntegrationAccountCommand>
 */
#[Handles(RenewIntegrationAccountCommand::class)]
final readonly class RenewIntegrationAccountHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private IntegrationClient $client,
        private StagedSeals $seals,
        private KeyDetailsFinder $keys,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  RenewIntegrationAccountCommand  $command
     * @return StagedSeal<SealedIntegrationToken>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The token checked and sealed for the account it renews.
     *
     * @param  RenewIntegrationAccountCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegrationToken>
     */
    private function sealFor(RenewIntegrationAccountCommand $command, Closure $seal): Option
    {
        return IntegrationAccount::findById($command->accountId)
            ->map($this->sealedFor(?, $command->data, $seal));
    }

    /**
     * Reads from the service who the token belongs to, and seals it only when that is the account's own identity.
     *
     * @param  IntegrationAccount  $account
     * @param  RenewIntegrationAccountData  $data
     * @param  Closure(string, string): string  $seal
     * @return SealedIntegrationToken
     */
    private function sealedFor(
        IntegrationAccount $account,
        RenewIntegrationAccountData $data,
        Closure $seal,
    ): SealedIntegrationToken {
        $service = $account->takingToken($data);
        $identity = $this->client->identityOf($service, $data->token);
        $owner = $account->secretOwnerFor($identity);
        $details = $this->keys->detailsOf($service->key, $service->host, $data->token);

        return new SealedIntegrationToken($identity, $seal($data->token, $owner), $details);
    }

    /**
     * Approves the account's reads with the sealed token and erases the token it held before.
     *
     * @param  IntegrationAccount  $account
     * @param  RenewIntegrationAccountData  $data
     * @param  StagedSeal<SealedIntegrationToken>  $seal
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(
        IntegrationAccount $account,
        RenewIntegrationAccountData $data,
        StagedSeal $seal,
    ): Generator {
        yield new EraseAccountToken($account->renew($data, $seal->take()->get()));

        return $account;
    }
}
