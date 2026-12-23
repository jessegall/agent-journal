<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TryAutomationRunAgain;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\AutomationAccess;
use Generator;

#[Handles(TryAutomationRunAgainCommand::class)]
final readonly class TryAutomationRunAgainHandler extends CommandHandler
{
    public function __construct(private AutomationAccess $access, private CurrentActor $current) {}

    /**
     * The run of the automation, which does its work once this is stored; work that is done is not done again.
     *
     * @param  TryAutomationRunAgainCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, AutomationRun>
     */
    public function handle(TryAutomationRunAgainCommand $command, Automation $automation): Generator
    {
        $caller = $this->current->actor();

        $this->access->assertMayRun($caller, $automation);

        $run = $automation->getRun($command->runId);

        $automation->tryAgain($run);

        yield new PerformAutomationRun($run->id, new Some($caller->actorId()))->onConnection('sync');

        return $run;
    }
}
