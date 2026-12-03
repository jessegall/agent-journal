<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Drivers\Hooks\Hook\HookHistoryRetention;
use Illuminate\Console\Command;

final class PruneHookHistoryCommand extends Command
{
    protected $signature = 'hooks:prune';

    protected $description = 'Remove hook calls and closed stacks past their retention';

    public function handle(HookHistoryRetention $pruning): int
    {
        $pruned = $pruning->prune();

        $summary = sprintf(
            'Removed %d hook calls and %d closed stacks, and the raw output of %d stop results.',
            $pruned->hookCalls,
            $pruned->closedStacks,
            $pruned->stopOutputs,
        );

        $this->info($summary);

        return self::SUCCESS;
    }
}
