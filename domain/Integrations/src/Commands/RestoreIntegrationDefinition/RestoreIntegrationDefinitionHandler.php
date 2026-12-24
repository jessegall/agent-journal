<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreIntegrationDefinition;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\IntegrationAccount;
use Generator;

#[Handles(RestoreIntegrationDefinitionCommand::class)]
final readonly class RestoreIntegrationDefinitionHandler extends CommandHandler
{
    /**
     * Gives the account the version before back with the sign-in it has; refused when that version was at another
     * address or signed in another way, as it needs the key again.
     *
     * @param  IntegrationAccount  $account
     * @param  RestoreIntegrationDefinitionData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, EraseAccountToken, mixed, IntegrationAccount>
     */
    public function handle(IntegrationAccount $account, RestoreIntegrationDefinitionData $data, Actor $actor): Generator
    {
        $service = $account->serviceBefore($data->version);

        foreach ($account->describeAgain($actor, new SealedIntegration($service)) as $unused) {
            yield new EraseAccountToken($unused);
        }

        return $account;
    }
}
