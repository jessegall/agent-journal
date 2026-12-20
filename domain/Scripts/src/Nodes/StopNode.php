<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\StateResponse;
use Domain\Scripts\Attributes\Keyword;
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
        return Keyword::of(StopKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new None();
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        yield StateResponse::stop(__('scripts.prompts.stopped'));
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $keyword = Keyword::of(StopKeyword::class);

        $validation->refuseUnderEvent($this->line, $keyword->words);

        $validation->requireActorTypes($keyword->recipients, $keyword->words, $this->line);
    }
}
