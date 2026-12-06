<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Agents\TurnDispatchSettings;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class ReleaseTurnDispatchClaimsHandler implements CommandHandler
{
    public function __construct(
        private TurnDispatchSettings $settings,
        #[Resolver(lock: true)]
        private TurnDispatchResolver $turnDispatchResolver,
    ) {}

    public function handle(ReleaseTurnDispatchClaimsCommand $command): void
    {
        foreach (array_values($this->turnDispatchResolver->claimedLocked($this->settings->mostStarting())->many()->resolve()->all()) as $dispatch) {
            $dispatch->waitUntil(CarbonImmutable::now());
        }
    }
}
