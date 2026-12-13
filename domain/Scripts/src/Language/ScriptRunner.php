<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;

/**
 * Runs a script's handlers for one source and yields lines for the agent, a deny when a REQUIRE fails, and the
 * commands it dispatches as the agent.
 */
final readonly class ScriptRunner
{
    /**
     * Runs the statements of the handlers with the objects they read; what each gives comes with the statement's line.
     *
     * @param  list<HandlerNode>  $handlers
     * @param  array<string, mixed>  $objects
     * @return iterable<int, ContextLine|StateResponse|Command>
     */
    public function run(array $handlers, array $objects): iterable
    {
        $evaluation = new ScriptEvaluation($objects);

        foreach ($handlers as $handler) {
            foreach ($handler->statements as $statement) {
                foreach ($statement->run($evaluation) as $given) {
                    yield $statement->line => $given;
                }
            }
        }
    }
}
