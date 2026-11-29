<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\PassIntegrationContinue;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\BrowserHandoff;
use Carbon\CarbonImmutable;

/**
 * Spends the continue code with the browser's cookie and opens the provider's consent.
 */
final readonly class PassIntegrationContinueHandler implements CommandHandler
{
    public function __construct(private BrowserHandoff $handoff) {}

    public function handle(PassIntegrationContinueCommand $command): string
    {
        return $this->handoff->continue($command->code, $command->cookies, CarbonImmutable::now());
    }
}
