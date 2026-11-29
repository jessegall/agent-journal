<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\StartIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\ConnectStarts;
use App\Connections\Integrations\Values\InstanceBase;
use Carbon\CarbonImmutable;

/**
 * Begins the owner's Connect at the instance and mints its first browser step.
 */
final readonly class StartIntegrationHandler implements CommandHandler
{
    public function __construct(private ConnectStarts $starts, private BrowserHandoff $handoff) {}

    public function handle(StartIntegrationCommand $command): string
    {
        $now = CarbonImmutable::now();
        $base = InstanceBase::fromHttps($command->baseAddress);
        $attempt = $this->starts->start($command->dispatchedBy(), $command->provider, $base, $command->requestId, $now);

        return $this->handoff->start($attempt, $now);
    }
}
