<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateDescribedAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\DescribedServiceData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\SignInSeal;

#[Handles(CreateDescribedAccountCommand::class)]
final readonly class CreateDescribedAccountHandler extends CommandHandler
{
    public function __construct(private SignInSeal $signIns) {}

    /**
     * Seals the sign-in, when the service has one, and makes the account that holds it.
     */
    public function handle(DescribedServiceData $data, Actor $actor): IntegrationAccount
    {
        $owner = IntegrationAccount::describedSecretOwner($actor->actorId(), $data->accountId);

        return IntegrationAccount::createDescribed($actor, $this->signIns->sealIntegration($data, $owner));
    }
}
