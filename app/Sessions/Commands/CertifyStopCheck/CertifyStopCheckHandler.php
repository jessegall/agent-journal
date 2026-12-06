<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\StopCheckResolver;

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopCheck = StopCheckResolver::ofStop($command->stop())->one()->resolve();
        $stopCheck->certify();
    }
}
