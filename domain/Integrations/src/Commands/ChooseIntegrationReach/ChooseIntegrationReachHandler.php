<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseIntegrationReach;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\ChooseIntegrationReachData;
use Domain\Integrations\Models\DescribedService;

#[Handles(ChooseIntegrationReachCommand::class)]
final readonly class ChooseIntegrationReachHandler extends CommandHandler
{
    /**
     * Keeps where the integration is used; refused for anyone but its owner.
     */
    public function handle(
        DescribedService $service,
        Actor $actor,
        ChooseIntegrationReachData $data,
    ): DescribedService {
        $service->useIn($actor, $data->reach);

        return $service;
    }
}
