<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;
use Generator;
use Override;

/**
 * @implements StagesData<UpdateIntegrationAccountCommand>
 */
#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private IntegrationTokenSealer $sealer,
        private ActorResolver $actors,
        private StagedSeals $seals,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  UpdateIntegrationAccountCommand  $command
     * @return StagedSeal<SealedIntegrationToken>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The token checked and sealed for the account that waits on the code.
     *
     * @param  UpdateIntegrationAccountCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegrationToken>
     */
    private function sealFor(UpdateIntegrationAccountCommand $command, Closure $seal): Option
    {
        return IntegrationAccount::findById($command->accountId)
            ->map($this->sealedFor(?, $command->data, $seal));
    }

    /**
     * The token sealed for the account, which refuses a code it does not wait on.
     *
     * @param  IntegrationAccount  $account
     * @param  UpdateIntegrationAccountData  $data
     * @param  Closure(string, string): string  $seal
     * @return SealedIntegrationToken
     */
    private function sealedFor(
        IntegrationAccount $account,
        UpdateIntegrationAccountData $data,
        Closure $seal,
    ): SealedIntegrationToken {
        $waiting = $account->acceptingCode($data);

        return $this->sealer->seal($waiting->service(), $data->token, $waiting->secretOwner(), $seal);
    }

    /**
     * Connects the account with the sealed token and who it belongs to.
     *
     * @param  UpdateIntegrationAccountCommand  $command
     * @param  IntegrationAccount  $account
     * @param  UpdateIntegrationAccountData  $data
     * @param  StagedSeal<SealedIntegrationToken>  $seal
     * @return Generator<int, UpdateUseRequester, mixed, IntegrationAccount>
     */
    public function handle(
        UpdateIntegrationAccountCommand $command,
        IntegrationAccount $account,
        UpdateIntegrationAccountData $data,
        StagedSeal $seal,
    ): Generator {
        $owner = $command->ownerId->map($this->actors->actorOf(...));

        $account->updateWith($data, $seal->take()->get(), $owner);

        yield new UpdateUseRequester();

        return $account;
    }
}
