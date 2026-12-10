<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Drivers\KeptDriverOwner;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class ServeDriversCommand extends Command
{
    protected $signature = 'agents:serve-drivers';

    protected $description = 'Run the driver owner: keep each kept driver running between turns and hand it its turns';

    public function handle(KeptDriverOwner $owner): int
    {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, fn () => $owner->stop());
        pcntl_signal(SIGINT, fn () => $owner->stop());

        $owner->serve();

        return self::SUCCESS;
    }
}
