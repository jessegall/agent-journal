<?php

declare(strict_types=1);

namespace Domain\Scripts\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Keywords\IfKeyword;
use Domain\Scripts\Language\Grammar\Nodes\ConditionNode;
use Override;

/**
 * IF with its condition, its statements, and the statements after ELSE.
 */
final class IfNode extends ScriptNode
{
    /**
     * @param  ConditionNode  $condition
     * @param  string  $conditionText
     * @param  list<ScriptNode>  $children
     * @param  list<ScriptNode>  $otherwise
     * @param  int  $line
     */
    public function __construct(
        public readonly ConditionNode $condition,
        public readonly string $conditionText,
        public readonly array $children,
        public readonly array $otherwise,
        public readonly int $line,
    ) {}

    #[Override]
    public function keyword(): string
    {
        return IfKeyword::words();
    }

    #[Override]
    public function summary(): string
    {
        return $this->conditionText;
    }

    #[Override]
    public function run(ScriptRun $run): iterable
    {
        $chosen = $this->condition->holds($run) ? $this->children : $this->otherwise;

        foreach ($chosen as $statement) {
            yield from $statement->run($run);
        }
    }

    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $this->condition->validate($validation);

        foreach ([
            ...$this->children,
            ...$this->otherwise,
        ] as $statement) {
            $statement->validate($validation);
        }
    }
}
