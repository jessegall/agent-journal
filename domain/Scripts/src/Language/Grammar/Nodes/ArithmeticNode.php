<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use App\Engine\Scripting\Enums\ScriptType;
use Domain\Scripts\Language\Lexing\SourcePositionData;
use Override;

/**
 * Two numbers worked into one, such as stops + 1.
 */
abstract class ArithmeticNode extends OperandNode
{
    final public function __construct(
        public readonly OperandNode $left,
        public readonly OperandNode $right,
        public readonly SourcePositionData $position,
    ) {}

    /**
     * The two numbers worked into one, from where the left one stands.
     */
    final public static function of(OperandNode $left, OperandNode $right): static
    {
        return new static($left, $right, $left->position);
    }

    /**
     * The number the two numbers make.
     */
    abstract protected function combine(int|float $left, int|float $right): int|float;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function valueIn(ScriptRun $run): mixed
    {
        return $this->combine(self::numberOf($this->left->valueIn($run)), self::numberOf($this->right->valueIn($run)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function typeIn(ScriptValidation $validation): Option
    {
        return new Some(ScriptType::Number);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function validateWith(ScriptValidation $validation): void
    {
        foreach ([
            $this->left,
            $this->right,
        ] as $operand) {
            $operand->validateWith($validation);

            foreach ($operand->typeIn($validation) as $type) {
                $this->validateNumber($validation, $type);
            }
        }
    }

    /**
     * Adds a problem when the operand is no number.
     */
    private function validateNumber(ScriptValidation $validation, ScriptType $type): void
    {
        if ($type->isNot(ScriptType::Number)) {
            $validation->refuse($this->position->line, __('scripts.language.grammar.nodes.arithmetic.takes_numbers', ['type' => $type->label()]));
        }
    }

    /**
     * The value as a number; a value that is no number counts as 0.
     */
    private static function numberOf(mixed $value): int|float
    {
        $isNumber = is_int($value) || is_float($value);

        if ($isNumber) {
            return $value;
        }

        return 0;
    }
}
