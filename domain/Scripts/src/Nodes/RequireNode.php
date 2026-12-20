<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Scripts\Attributes\Keyword;
use Domain\Scripts\Contracts\ScriptRun;
use Domain\Scripts\Contracts\ScriptValidation;
use Domain\Scripts\Keywords\RequireKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Domain\Scripts\Language\HandlerEnd;
use Domain\Scripts\Language\ScriptNode;
use Generator;
use Override;

/**
 * REQUIRE with the condition that must hold, and the condition as it was written: when it does not hold, the handler
 * ends there, quietly.
 */
final class RequireNode extends ScriptNode
{
    public function __construct(
        public readonly ConditionNode $condition,
        public readonly string $conditionText,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return Keyword::of(RequireKeyword::class)->words;
    }

    #[Override]
    public function summary(): Option
    {
        return new Some($this->conditionText);
    }

    #[Override]
    public function uses(): array
    {
        return [$this->type, ...$this->condition->uses()];
    }

    #[Override]
    public function run(ScriptRun $run): Generator
    {
        if (! $this->condition->holds($run)) {
            yield new HandlerEnd();
        }
    }

    #[Override]
    public function validateWith(ScriptValidation $validation): void
    {
        $this->condition->validateWith($validation);
    }
}
