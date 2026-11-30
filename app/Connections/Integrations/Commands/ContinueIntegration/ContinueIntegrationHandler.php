<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ContinueIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\BrowserHandoff;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use Carbon\CarbonImmutable;

/**
 * Mints a fresh first browser step for the owner's own attempt while it still waits for its browser.
 */
final readonly class ContinueIntegrationHandler implements CommandHandler
{
    public function __construct(private BrowserHandoff $handoff) {}

    public function handle(ContinueIntegrationCommand $command): string
    {
        $attempt = ConnectAttempt::findLockedOfOwner($command->attemptId, $command->dispatchedBy());

        $waiting = [
            AttemptPhase::Reserved,
            AttemptPhase::AwaitingRegistration,
        ];

        if (! in_array($attempt->phase, $waiting, true)) {
            throw IntegrationAttemptRefused::notIn($attempt->phase, ...$waiting);
        }

        return $this->handoff->start($attempt, CarbonImmutable::now());
    }
}
