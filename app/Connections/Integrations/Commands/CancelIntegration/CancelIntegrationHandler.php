<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\CancelIntegration;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Integrations\CallbackIngress;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use Carbon\CarbonImmutable;

/**
 * Ends the owner's own attempt as cancelled and releases its gateway demand; cancelling again changes nothing.
 */
final readonly class CancelIntegrationHandler implements CommandHandler
{
    public function __construct(private CallbackIngress $ingress) {}

    public function handle(CancelIntegrationCommand $command): void
    {
        $attempt = ConnectAttempt::findLockedOfOwner($command->attemptId, $command->dispatchedBy());
        $attempt->end(AttemptPhase::Cancelled, 'You cancelled the connection.');
        $this->ingress->release($attempt->id, CarbonImmutable::now());
    }
}
