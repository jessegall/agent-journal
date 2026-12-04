<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Agents\TurnDispatchSettings;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\TurnDispatch;
use Carbon\CarbonImmutable;

final readonly class ReleaseTurnDispatchClaimsHandler implements CommandHandler
{
    public function __construct(private TurnDispatchSettings $settings) {}

    public function handle(ReleaseTurnDispatchClaimsCommand $command): void
    {
        foreach (TurnDispatch::findClaimedLocked($this->settings->mostStarting()) as $dispatch) {
            $dispatch->waitUntil(CarbonImmutable::now());
        }
    }
}
