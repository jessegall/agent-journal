<?php

declare(strict_types=1);

namespace App\Agents\Commands\ReleaseTurnDispatchClaims;

use App\Agents\TurnDispatchConfiguration;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Locked;
use Carbon\CarbonImmutable;

final readonly class ReleaseTurnDispatchClaimsHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private TurnDispatchResolver $dispatch,

        // ----------[ Dependencies ]----------

        private TurnDispatchConfiguration $settings,

    ) {}

    public function handle(ReleaseTurnDispatchClaimsCommand $command): void
    {
        foreach (array_values($this->dispatch->claimed($this->settings->mostStarting())->many()->resolve()->all()) as $dispatch) {
            $dispatch->waitUntil(CarbonImmutable::now());
        }
    }
}
