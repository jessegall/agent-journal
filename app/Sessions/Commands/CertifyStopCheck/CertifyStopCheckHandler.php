<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Bus\Contracts\CommandHandler;
use App\Sessions\Models\StopCheck;

final readonly class CertifyStopCheckHandler implements CommandHandler
{
    public function handle(CertifyStopCheckCommand $command): void
    {
        $stopCheck = StopCheck::findOfStop($command->stop());
        $stopCheck->certify();
    }
}
