<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\InterruptQuietSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Jobs\RecordNativeSubagentTurn;
use Domain\Core\Agents\Models\Agent;
use Generator;

/**
 * Interrupts the native child while it still counts as running.
 */
#[Handles(InterruptQuietSubagentCommand::class)]
final readonly class InterruptQuietSubagentHandler extends CommandHandler
{
    /**
     * Interrupts the child and records its turn; one that reported its stop meanwhile stays finished.
     *
     * @param  InterruptQuietSubagentCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, RecordNativeSubagentTurn>
     */
    public function handle(InterruptQuietSubagentCommand $command, Agent $agent): Generator
    {
        if (! $agent->getNativeOccurrence()->isRunning()) {
            return;
        }

        $occurrence = $agent->interruptNativeOccurrence();

        yield RecordNativeSubagentTurn::forOccurrence($agent, $occurrence);
    }
}
