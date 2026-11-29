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

        if (! in_array($attempt->phase, [AttemptPhase::Reserved, AttemptPhase::AwaitingRegistration], true)) {
            throw IntegrationAttemptRefused::notIn($attempt->phase, AttemptPhase::Reserved, AttemptPhase::AwaitingRegistration);
        }

        return $this->handoff->start($attempt, CarbonImmutable::now());
    }
}
