<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;
use Generator;

#[Handles(CreateIntegrationAccountCommand::class)]
final readonly class CreateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(
        private IntegrationTokenSealer $sealer,
        private IntegrationRegistry $services,
    ) {}

    /**
     * Creates the waiting account with its one-time code, and connects it at once with the token when one is given.
     *
     * @param  Actor  $actor
     * @param  CreateIntegrationAccountData  $data
     * @return Generator<int, UpdateUseRequester, mixed, IntegrationAccount>
     */
    public function handle(Actor $actor, CreateIntegrationAccountData $data): Generator
    {
        $service = $this->services->get($data->provider);
        $account = IntegrationAccount::create($actor, $data->name, $service);

        foreach ($data->token as $token) {
            $sealed = $this->sealer->seal($service, $token, $account->secretOwner());
            $code = $account->oneTimeCode()->getOrThrow(IntegrationAccountRefused::codeRefused());
            $update = UpdateIntegrationAccountData::connecting($code, $token, $data->approval);

            $account->updateWith($update, $sealed);
        }

        yield new UpdateUseRequester();

        return $account;
    }
}
