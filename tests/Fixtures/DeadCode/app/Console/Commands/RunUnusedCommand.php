<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Commands\UnusedTask\UnusedTaskCommand;
use Illuminate\Console\Command;

final class RunUnusedCommand extends Command
{
    protected $signature = 'fixture:unused';

    public function handle(): void
    {
        new UnusedTaskCommand();
    }
}
