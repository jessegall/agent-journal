<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\ScriptDelivery;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use PhpOption\Option;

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
     * @param  ScriptNameResolver  $names
     * @param  array<string, mixed>  $objects
     * @param  Option<ScriptRecipient>  $recipient  the type of actor the run is for; none in a test
     * @param  ScriptDelivery  $delivery  whether the actor reads the run's text in its reply, or later
     * @return iterable<int, ContextLine|StateResponse|Command>
     */
    public function run(
        array $handlers,
        ScriptNameResolver $names,
        array $objects,
        Option $recipient,
        ScriptDelivery $delivery,
    ): iterable {
        $evaluation = new ScriptEvaluation($objects, $recipient, $names, $delivery);

        foreach ($handlers as $handler) {
            yield from $this->runHandler($handler, $evaluation);
        }
    }

    /**
     * Runs one handler's statements until a REQUIRE that does not hold ends it.
     *
     * @param  HandlerNode  $handler
     * @param  ScriptEvaluation  $evaluation
     * @return iterable<int, ContextLine|StateResponse|Command>
     */
    private function runHandler(HandlerNode $handler, ScriptEvaluation $evaluation): iterable
    {
        foreach ($handler->statements as $statement) {
            foreach ($statement->run($evaluation) as $given) {
                if ($given instanceof HandlerEnd) {
                    return;
                }

                yield $statement->line => $given;
            }
        }
    }
}
