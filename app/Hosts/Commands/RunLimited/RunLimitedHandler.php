<?php

declare(strict_types=1);

namespace App\Hosts\Commands\RunLimited;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Protocol\HostInstructions;
use App\Hosts\Protocol\Payloads\HostLimitedPlanPayload;
use App\Hosts\Values\LimitedRun;
use App\Values\HostInstructionSource;

/**
 * Makes the run_limited instruction of the host and answers its id.
 */
final readonly class RunLimitedHandler implements CommandHandler
{
    public function __construct(private HostInstructions $instructions) {}

    public function handle(RunLimitedCommand $command): string
    {
        $plan = HostLimitedPlanPayload::from([
            'fence' => $command->fence,
            'waiting' => $command->waiting,
            'budget_ms' => $command->budgetMs,
            'runs' => array_map(fn (LimitedRun $run) => $run->plan(), $command->runs),
        ]);

        return $this->instructions->runLimited($command->hostId, HostInstructionSource::fromJournal(), $plan)->getKey();
    }
}
