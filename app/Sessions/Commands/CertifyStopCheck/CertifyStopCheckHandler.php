<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private StopCheckResolver $check,

    ) {}

    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopCheck = $this->check->forStop($command->stop())->one()->resolve();
        $stopCheck->certify();
    }
}
