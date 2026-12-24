<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateDescribedService;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\SignInSeal;

#[Handles(CreateDescribedServiceCommand::class)]
final readonly class CreateDescribedServiceHandler extends CommandHandler
{
    public function __construct(private SignInSeal $signIns) {}

    /**
     * Seals the sign-in, when the service has one, and saves the service with the account that holds it.
     */
    public function handle(DescribedServiceData $data, Actor $actor): DescribedService
    {
        $owner = IntegrationAccount::describedSecretOwner($actor->actorId(), $data->accountId);

        return DescribedService::create($actor, $this->signIns->sealIntegration($data, $owner));
    }
}
