<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\IntegrationTokenSealer;
use Generator;

#[Handles(UpdateIntegrationAccountCommand::class)]
final readonly class UpdateIntegrationAccountHandler extends CommandHandler
{
    public function __construct(private IntegrationTokenSealer $sealer, private ActorResolver $actors) {}

    /**
     * Reads from the account's service who the token belongs to, seals the token and connects the account with both.
     *
     * @param  UpdateIntegrationAccountCommand  $command
     * @param  IntegrationAccount  $account
     * @param  UpdateIntegrationAccountData  $data
     * @return Generator<int, UpdateUseRequester, mixed, IntegrationAccount>
     */
    public function handle(
        UpdateIntegrationAccountCommand $command,
        IntegrationAccount $account,
        UpdateIntegrationAccountData $data,
    ): Generator {
        $owner = $command->ownerId->map($this->actors->actorOf(...));
        $waiting = $account->acceptingCode($data);
        $sealed = $this->sealer->seal($waiting->service(), $data->token, $waiting->secretOwner());

        $account->updateWith($data, $sealed, $owner);

        yield new UpdateUseRequester();

        return $account;
    }
}
