<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateDescribedService;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\SignInSeal;
use Override;

/**
 * @implements StagesData<CreateDescribedServiceCommand>
 */
#[Handles(CreateDescribedServiceCommand::class)]
final readonly class CreateDescribedServiceHandler extends CommandHandler implements StagesData
{
    public function __construct(
        private SignInSeal $signIns,
        private StagedSeals $seals,
    ) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  CreateDescribedServiceCommand  $command
     * @return StagedSeal<SealedIntegration>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * The reviewed service with its sign-in, when it has one, sealed for the signed-in actor.
     *
     * @param  CreateDescribedServiceCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegration>
     */
    private function sealFor(CreateDescribedServiceCommand $command, Closure $seal): Option
    {
        $owner = IntegrationAccount::describedSecretOwner($command->authenticatedActorId, $command->data->accountId);

        return new Some($this->signIns->sealIntegration($command->data, $owner, $seal));
    }

    /**
     * Saves the service with the account that holds its sealed sign-in.
     *
     * @param  Actor  $actor
     * @param  StagedSeal<SealedIntegration>  $seal
     * @return DescribedService
     */
    public function handle(Actor $actor, StagedSeal $seal): DescribedService
    {
        return DescribedService::create($actor, $seal->take()->get());
    }
}
