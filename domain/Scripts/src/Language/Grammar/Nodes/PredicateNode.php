<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptPredicate;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Override;

/**
 * One operand and a question about it, such as hook.closingWords IS EMPTY.
 */
final readonly class PredicateNode implements ConditionNode
{
    public function __construct(public OperandNode $operand, public ScriptPredicate $predicate) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return $this->predicate->holds($this->operand->valueIn($run));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $this->operand->validate($validation);

        foreach ($this->operand->typeIn($validation) as $type) {
            $this->validateType($validation, $type);
        }
    }

    /**
     * Adds a problem when the question cannot be asked of a value of the type.
     */
    private function validateType(ScriptValidation $validation, ScriptType $type): void
    {
        $types = $this->predicate->types();
        $isTaken = $types === [] || in_array($type, $types, true);

        if (! $isTaken) {
            $validation->refuse($this->operand->position->line, __('scripts.language.grammar.nodes.comparison.type', [
                'words' => implode(' ', $this->predicate::words()),
                'type' => $type->label(),
            ]));
        }
    }
}
