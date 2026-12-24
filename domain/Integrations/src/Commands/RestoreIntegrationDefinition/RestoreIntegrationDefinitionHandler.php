<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreIntegrationDefinition;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\RestoreIntegrationDefinitionData;
use Domain\Integrations\Dto\SealedIntegration;
use Domain\Integrations\Jobs\EraseAccountToken;
use Domain\Integrations\Models\DescribedService;
use Generator;

#[Handles(RestoreIntegrationDefinitionCommand::class)]
final readonly class RestoreIntegrationDefinitionHandler extends CommandHandler
{
    /**
     * Gives the service the version before back with the sign-in it has; refused when that version was at another
     * address or signed in another way, as it needs the key again.
     *
     * @param  DescribedService  $service
     * @param  RestoreIntegrationDefinitionData  $data
     * @param  Actor  $actor
     * @return Generator<mixed, EraseAccountToken, mixed, DescribedService>
     */
    public function handle(DescribedService $service, RestoreIntegrationDefinitionData $data, Actor $actor): Generator
    {
        $sealed = new SealedIntegration($service->serviceBefore($data->version));

        foreach ($service->describeAgain($actor, $sealed) as $unused) {
            yield new EraseAccountToken($unused);
        }

        return $service;
    }
}
