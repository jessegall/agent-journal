<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Drivers\Commands\CancelDriverRequest\CancelDriverRequestCommand as CancelDriverRequest;
use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Exceptions\ConsoleOwnerMissing;
use Illuminate\Console\Command;

/**
 * The owner cancels a driver request that has not started.
 */
final class CancelDriverRequestCommand extends Command
{
    protected $signature = 'agents:request-cancel {request : The driver request} {--row-version= : The row version you read} {--reason= : Why}';

    protected $description = 'Cancel a driver request that has not started';

    /**
     * @throws ConsoleOwnerMissing
     */
    public function handle(ConsoleOwner $owner, CommandBus $commands): int
    {
        return $owner->within(function () use ($commands): int {
            $rowVersion = $commands->run(new CancelDriverRequest(
                (string) $this->argument('request'),
                (int) $this->option('row-version'),
                (string) $this->option('reason'),
            ));

            $this->line("Cancelled. Its row version is now {$rowVersion}.");

            return self::SUCCESS;
        });
    }
}
