<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateAnswer;

/**
 * Runs a script's handlers of one trigger with the objects it reads, yielding what a state yields: lines for the agent,
 * a deny when a REQUIRE does not hold, and the commands it dispatches as the agent.
 */
final readonly class ScriptRunner
{
    /**
     * Runs the statements of the script's handlers for the trigger.
     *
     * @param  array<string, mixed>  $objects
     * @return iterable<ContextLine|StateAnswer|Command>
     */
    public function run(ParsedScript $script, string $trigger, array $objects, string $actorId): iterable
    {
        $run = new ScriptRun($objects, $actorId);

        foreach ($script->handlersOf($trigger) as $handler) {
            foreach ($handler->statements as $statement) {
                yield from $statement->run($run);
            }
        }
    }
}
