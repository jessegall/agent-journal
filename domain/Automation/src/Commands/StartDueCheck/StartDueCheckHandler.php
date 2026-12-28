<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\StartDueCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Models\Automation;
use Generator;

/**
 * Reserves the due check of the automation, so it starts once.
 */
#[Handles(StartDueCheckCommand::class)]
final readonly class StartDueCheckHandler extends CommandHandler
{
    /**
     * The run of its command, when it is due.
     *
     * @param  Automation  $automation
     * @return Generator<int, PerformCheck, mixed, void>
     */
    public function handle(Automation $automation): Generator
    {
        foreach ($automation->startCheck(manual: false) as $attempt) {
            yield new PerformCheck($automation->id, $attempt, $automation->edited_version);
        }
    }
}
