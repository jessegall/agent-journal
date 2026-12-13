<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptComparison;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Override;

/**
 * Two operands compared by a comparison, such as hook.prompt STARTS WITH "deploy".
 */
final readonly class ComparisonNode implements ConditionNode
{
    public function __construct(public OperandNode $left, public ScriptComparison $comparison, public OperandNode $right) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holds(ScriptRun $run): bool
    {
        return $this->comparison->holds($this->left->valueIn($run), $this->right->valueIn($run));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $this->left->validate($validation);
        $this->right->validate($validation);

        foreach ($this->left->typeIn($validation) as $type) {
            $this->validateType($validation, $type, $this->comparison->operands()->takesLeft($type));
        }

        foreach ($this->right->typeIn($validation) as $type) {
            $this->validateType($validation, $type, $this->comparison->operands()->takesRight($type));
        }
    }

    /**
     * Adds a problem when the comparison does not take a value of the type.
     */
    private function validateType(ScriptValidation $validation, ScriptType $type, bool $isTaken): void
    {
        if (! $isTaken) {
            $validation->refuse($this->left->position->line, __('scripts.language.grammar.nodes.comparison.type', [
                'words' => implode(' ', $this->comparison::words()),
                'type' => $type->label(),
            ]));
        }
    }
}
