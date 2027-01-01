<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Commands\Concerns\SealsForAccount;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;
use Generator;

/**
 * @implements StagesData<UpdateIntegrationAccountCommand>
 */
#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler implements StagesData
{
    /**
     * @use SealsForAccount<UpdateIntegrationAccountCommand>
     */
    use SealsForAccount;

    public function __construct(
        private IntegrationTokenSealer $sealer,
        private ActorResolver $actors,
        private StagedSeals $seals,
    ) {}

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
