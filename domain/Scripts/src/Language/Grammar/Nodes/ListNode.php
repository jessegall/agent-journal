<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An operand that is a list of values in parentheses, such as ("open", "started").
 */
final readonly class ListNode extends OperandNode
{
    /**
     * @param  list<OperandNode>  $values
     * @param  SourcePosition  $position
     */
    public function __construct(public array $values, public SourcePosition $position) {}

    #[Override]
    public function valueIn(ScriptRun $run): mixed
    {
        return array_map(static fn (OperandNode $value): mixed => $value->valueIn($run), $this->values);
    }

    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return new Some(ScriptType::List);
    }

    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        foreach ($this->values as $value) {
            $value->validate($validation);
        }
    }
}
