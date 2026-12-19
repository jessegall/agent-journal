<?php

declare(strict_types=1);

namespace Domain\Scripts\Language;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\ContextLine;
use App\Engine\States\StateResponse;
use Domain\Scripts\Commands\OpenScriptPage\OpenScriptPageCommand;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Jobs\RunScriptDispatch;
use Domain\Scripts\Jobs\SendScriptText;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Runs\StoreClear;
use Domain\Scripts\Runs\StoreWrite;
use Generator;

/**
 * Runs a script's blocks for one trigger and yields lines for the agent, a deny when a REQUIRE fails, and the
 * commands it dispatches as the agent.
 */
final readonly class ScriptRunner
{
    /**
     * Runs the statements of the blocks with the objects they read; what each gives comes with the statement's line.
     *
     * @param  list<BlockNode>  $blocks
     * @param  ScriptNameResolver  $names
     * @param  array<string, mixed>  $objects
     * @param  Option<ScriptRecipient>  $recipient  the type of actor the run is for; none in a test
     * @param  ScriptDeliveryData  $delivery  whether the actor reads the run's text in its reply, or later
     * @param  array<string, mixed>  $storeStarts  the first value of each store, by the name the script calls it
     * @return Generator<int, ContextLine|StateResponse|RunScriptDispatch|SendScriptText|OpenScriptPageCommand|StoreWrite|StoreClear>
     */
    public function run(
        array $blocks,
        ScriptNameResolver $names,
        array $objects,
        ScriptDeliveryData $delivery,
        array $storeStarts,
        Option $recipient = new None(),
    ): Generator {
        foreach ($blocks as $block) {
            $evaluation = new ScriptEvaluation($objects, $names, $delivery, $storeStarts, $recipient);

            yield from $this->runBlock($block, $evaluation);
        }
    }

    /**
     * Runs one block's statements until a REQUIRE that does not hold ends it.
     *
     * @param  BlockNode  $block
     * @param  ScriptEvaluation  $evaluation
     * @return Generator<int, ContextLine|StateResponse|RunScriptDispatch|SendScriptText|OpenScriptPageCommand|StoreWrite|StoreClear>
     */
    private function runBlock(BlockNode $block, ScriptEvaluation $evaluation): Generator
    {
        foreach ($block->children as $statement) {
            foreach ($statement->run($evaluation) as $given) {
                if ($given instanceof HandlerEnd) {
                    return;
                }

                yield $statement->line => $given;
            }
        }
    }
}
