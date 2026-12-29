<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FinishCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Contracts\OpensOnPass;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\ActionRegistry;
use Generator;

/**
 * Records a check and queues its action if the check started failing.
 */
#[Handles(FinishCheckCommand::class)]
final readonly class FinishCheckHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions) {}

    /**
     * @param  FinishCheckCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, void>
     */
    public function handle(FinishCheckCommand $command, Automation $automation): Generator
    {
        $opensOnPass = $this->actions->available($automation->action->key)
            ->filter(static fn (object $action): bool => $action instanceof OpensOnPass)
            ->isDefined();

        $runs = $automation->finishCheck(
            $command->result,
            $command->attempt,
            $command->version,
            $command->manual,
            $opensOnPass,
        );

        foreach ($runs as $run) {
            yield new PerformAutomationRun($run->id);
        }
    }
}
