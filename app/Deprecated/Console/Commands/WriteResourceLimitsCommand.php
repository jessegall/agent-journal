<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Installation\ComposeBudget;
use Illuminate\Console\Command;

/**
 * @deprecated
 */
final class WriteResourceLimitsCommand extends Command
{
    protected $signature = 'installation:write-resource-limits';

    protected $description = 'Write the journal service resource limits for Docker Compose';

    public function handle(ComposeBudget $limits): int
    {
        $limits->write();

        return self::SUCCESS;
    }
}
