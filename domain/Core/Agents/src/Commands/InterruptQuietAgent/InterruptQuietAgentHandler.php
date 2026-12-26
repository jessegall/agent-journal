<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\InterruptQuietAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Jobs\RecordNativeAgentTurn;
use Domain\Core\Agents\Models\Agent;
use Generator;

/**
 * Interrupts the native child while it still counts as running.
 */
#[Handles(InterruptQuietAgentCommand::class)]
final readonly class InterruptQuietAgentHandler extends CommandHandler
{
    /**
     * Interrupts the child and records its turn; one that reported its stop meanwhile stays finished.
     *
     * @param  Agent  $agent
     * @return Generator<int, RecordNativeAgentTurn>
     */
    public function handle(Agent $agent): Generator
    {
        if (! $agent->getNativeOccurrence()->isRunning()) {
            return;
        }

        $occurrence = $agent->interruptNativeOccurrence();

        yield RecordNativeAgentTurn::forOccurrence($agent, $occurrence);
    }
}
