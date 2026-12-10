<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use Domain\Scripts\Data\DispatchOperand;
use Domain\Scripts\Data\ScriptCondition;
use Domain\Scripts\Data\ScriptRange;
use Domain\Scripts\Data\TextOperand;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\ScriptSyntaxError;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ParsedStatement extends Dto
{
    public function __construct(
        public readonly ScriptKeywordDefinition $keyword,
        public readonly ScriptRange $source,
        public readonly ScriptRange $operandSource,
        public readonly CommandOperand|ScriptCondition|TextOperand|BlockOperand|DispatchOperand $operand,
    ) {}

    public function commandKey(): string
    {
        if (! $this->isCommandOperand()) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $this->source, 'Expected a command key.');
        }

        return $this->operand->key;
    }

    /** @phpstan-assert-if-true CommandOperand $this->operand */
    private function isCommandOperand(): bool
    {
        return $this->operand instanceof CommandOperand;
    }
}
