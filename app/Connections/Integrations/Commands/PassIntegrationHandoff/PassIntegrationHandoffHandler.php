<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationHandoff;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\Values\ChallengeStep;
use Carbon\CarbonImmutable;

/**
 * Spends the handoff code and gives the browser its cookie.
 */
final readonly class PassIntegrationHandoffHandler implements CommandHandler
{
    public function __construct(private BrowserHandoff $handoff) {}

    public function handle(PassIntegrationHandoffCommand $command): ChallengeStep
    {
        return $this->handoff->handoff($command->code, CarbonImmutable::now());
    }
}
