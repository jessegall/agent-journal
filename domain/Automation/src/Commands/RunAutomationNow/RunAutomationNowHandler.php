<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationNow;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ReachAccess;
use Generator;

#[Handles(RunAutomationNowCommand::class)]
final readonly class RunAutomationNowHandler extends CommandHandler
{
    public function __construct(
        private CauseChain $chain,
        private CurrentActor $current,
        private ReachAccess $access,
    ) {}

    /**
     * Stores the run, and has its work done once it is stored.
     *
     * @param  RunAutomationNowCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, AutomationRun>
     */
    public function handle(RunAutomationNowCommand $command, Automation $automation): Generator
    {
        $caller = $this->current->actor();

        $run = $automation->runByHand(
            $caller,
            $this->access,
            $command->data->requestKey,
            $command->version,
            $this->chain->current(),
        );

        if ($run->status->is(RunStatus::Waiting)) {
            yield new PerformAutomationRun($run->id, new Some($caller->actorId()))->onConnection('sync');
        }

        return $run;
    }
}
