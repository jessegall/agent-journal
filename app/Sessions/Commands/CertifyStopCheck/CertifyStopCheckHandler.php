<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Sessions\Models\StopCheck;
use App\Support\Resolver\Attributes\Scoped;

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    /**
     * @param  StopCheckResolver<StopCheck>  $check
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(StopCheckResolver::OF_STOP_IN_ANY_SESSION)]
        private StopCheckResolver $check,

    ) {}

    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopCheck = $this->check->resolve();

        $stopCheck->certify();
    }
}
