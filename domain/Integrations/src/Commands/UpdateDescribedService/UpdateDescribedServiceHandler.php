<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateDescribedService;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\Command;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\StagesData;
use App\Engine\Options\Option;
use App\Engine\Secrets\StagedSeal;
use App\Engine\Secrets\StagedSeals;
use Closure;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Support\SignInSeal;
use Generator;
use Override;

/**
 * @implements StagesData<UpdateDescribedServiceCommand>
 */
#[Handles(UpdateDescribedServiceCommand::class)]
final readonly class UpdateDescribedServiceHandler extends CommandHandler implements StagesData
{
    public function __construct(private SignInSeal $signIns, private StagedSeals $seals) {}

    /**
     * The key sealed before the transaction.
     *
     * @param  UpdateDescribedServiceCommand  $command
     * @return StagedSeal<SealedIntegration>
     */
    #[Override]
    public function stagedFor(Command $command): StagedSeal
    {
        return $this->seals->of($this->sealFor($command, ?));
    }

    /**
     * What was reviewed with its new sign-in, when there is one, sealed for the service's account.
     *
     * @param  UpdateDescribedServiceCommand  $command
     * @param  Closure(string, string): string  $seal
     * @return Option<SealedIntegration>
     */
    private function sealFor(UpdateDescribedServiceCommand $command, Closure $seal): Option
    {
        return DescribedService::findById($command->serviceId)->map(
            fn (DescribedService $service): SealedIntegration => $this->signIns
                ->sealIntegration($command->data, $service->account->secretOwner(), $seal),
        );
    }

    /**
     * Gives the service what was reviewed, and erases the sign-in its account no longer uses.
     *
     * @param  DescribedService  $service
     * @param  Actor  $actor
     * @param  StagedSeal<SealedIntegration>  $seal
     * @return Generator<mixed, EraseAccountToken, mixed, DescribedService>
     */
    public function handle(DescribedService $service, Actor $actor, StagedSeal $seal): Generator
    {
        foreach ($service->describeAgain($actor, $seal->take()->get()) as $unused) {
            yield new EraseAccountToken($unused);
        }

        return $service;
    }
}
