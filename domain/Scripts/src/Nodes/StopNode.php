<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\StateResponse;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\StopKeyword;
use Domain\Scripts\Language\ScriptNode;
use Generator;
use Override;

/**
 * STOP: the turn of the agent ends.
 */
final class StopNode extends ScriptNode
{
    public function __construct(public readonly int $line) {}

    #[Override]
    public function keyword(): string
    {
        return StopKeyword::words();
    }

    #[Override]
    public function summary(): Option
    {
        return new None();
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        yield StateResponse::stop(__('scripts.nodes.stop_node.reason'));
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $validation->refuseUnderEvent($this->line, StopKeyword::words());

        $validation->requireActorTypes(new StopKeyword()->recipients(), StopKeyword::words(), $this->line);
    }
}
