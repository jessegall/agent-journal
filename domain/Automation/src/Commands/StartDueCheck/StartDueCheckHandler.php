<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\StartDueCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Models\Automation;
use Generator;

/**
 * Reserves the due check under its automation lock.
 */
#[Handles(StartDueCheckCommand::class)]
final readonly class StartDueCheckHandler extends CommandHandler
{
    /**
     * @param  StartDueCheckCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformCheck, mixed, void>
     */
    public function handle(StartDueCheckCommand $command, Automation $automation): Generator
    {
        foreach ($automation->startCheck(manual: false) as $attempt) {
            yield new PerformCheck($automation->id, $attempt, $automation->edited_version);
        }
    }
}
