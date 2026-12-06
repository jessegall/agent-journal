<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Drivers\Enums\PruneTrigger;
use App\Drivers\Jobs\RunOrphanedContainerPruner;
use Illuminate\Console\Command;
use Illuminate\Contracts\Bus\Dispatcher;

final class PruneOrphanedContainersCommand extends Command
{
    protected $signature = 'agents:prune-containers';

    protected $description = 'Queue a check of containers owned by this installation';

    public function handle(Dispatcher $jobs): int
    {
        $jobs->dispatch(new RunOrphanedContainerPruner(PruneTrigger::Startup));

        return self::SUCCESS;
    }
}
