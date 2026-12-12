<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;

/**
 * Runs a script's handlers for one trigger and yields lines for the agent, a deny when a REQUIRE fails, and the
 * commands it dispatches as the agent.
 */
final readonly class ScriptRunner
{
    /**
     * Runs the statements of the script's handlers for the trigger; what each gives comes with the statement's line.
     *
     * @param  array<string, mixed>  $objects
     * @return iterable<int, ContextLine|StateResponse|Command>
     */
    public function run(ParsedScript $script, string $trigger, array $objects): iterable
    {
        $evaluation = new ScriptEvaluation($objects);

        foreach ($script->handlersOf($trigger) as $handler) {
            foreach ($handler->statements as $statement) {
                foreach ($statement->run($evaluation) as $given) {
                    yield $statement->position->line => $given;
                }
            }
        }
    }
}
