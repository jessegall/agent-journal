<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Dto\SealedIntegrationToken;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;
use Generator;
use Override;

/**
 * @implements StagesData<CreateIntegrationAccountCommand>
 */
#[Handles(CreateIntegrationAccountCommand::class)]
final readonly class CreateIntegrationAccountHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private IntegrationTokenSealer $sealer,
        private IntegrationRegistry $services,
        private StagedSeals $seals,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  CreateIntegrationAccountCommand  $command
     * @return StagedSeal<SealedIntegrationToken>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The token checked and sealed for the signed-in actor; none for an account made without one.
     *
     * @param  CreateIntegrationAccountCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegrationToken>
     */
    private function sealFor(CreateIntegrationAccountCommand $command, Closure $seal): Option
    {
        $data = $command->data;
        $service = $this->services->get($data->provider);
        $owner = IntegrationAccount::secretOwnerOf($command->authenticatedActorId, $service->key);

        return $data->token->map($this->sealer->seal($service, ?, $owner, $seal));
    }

    /**
     * Creates the waiting account with its one-time code, and connects it at once with the token when one is given.
     *
     * @param  Actor  $actor
     * @param  CreateIntegrationAccountData  $data
     * @param  StagedSeal<SealedIntegrationToken>  $seal
     * @return Generator<int, UpdateUseRequester, mixed, IntegrationAccount>
     */
    public function handle(Actor $actor, CreateIntegrationAccountData $data, StagedSeal $seal): Generator
    {
        $service = $this->services->get($data->provider);
        $account = IntegrationAccount::create($actor, $data->name, $service);

        foreach ($data->token as $token) {
            $sealed = $seal->take()->get();
            $code = $account->oneTimeCode()->getOrThrow(IntegrationAccountRefused::codeRefused());
            $update = UpdateIntegrationAccountData::connecting($code, $token, $data->approval);

            $account->updateWith($update, $sealed);
        }

        yield new UpdateUseRequester();

        return $account;
    }
}
