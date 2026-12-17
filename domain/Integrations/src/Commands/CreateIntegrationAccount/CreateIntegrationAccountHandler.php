<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;

#[Handles(CreateIntegrationAccountCommand::class)]
final readonly class CreateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(
        private IntegrationTokenSealer $sealer,
        private IntegrationRegistry $services,
    ) {}

    /**
     * Creates the waiting account with its one-time code, and connects it at once with the token when one is given.
     */
    public function handle(Actor $actor, CreateIntegrationAccountData $data): IntegrationAccount
    {
        $service = $this->services->get($data->provider);
        $account = IntegrationAccount::create($actor, $service);

        foreach ($data->token as $token) {
            $sealed = $this->sealer->seal($service, $token, $account->secretOwner());
            $code = $account->oneTimeCode()->getOrElse('');
            $update = UpdateIntegrationAccountData::from(['code' => $code, 'token' => $token]);

            $account->updateWith($update, $sealed);
        }

        return $account;
    }
}
