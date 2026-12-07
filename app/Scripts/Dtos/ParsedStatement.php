<?php

declare(strict_types=1);

namespace App\Scripts\Dtos;

use Domain\Scripts\Enums\DiagnosticCode;
use App\Scripts\Data\DispatchOperand;
use App\Scripts\Data\ScriptCondition;
use App\Scripts\Data\ScriptRange;
use App\Scripts\Data\TextOperand;
use App\Scripts\Exceptions\ScriptSyntaxError;
use Spatie\LaravelData\Dto;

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
        if (! $this->operand instanceof CommandOperand) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $this->source, 'Expected a command key.');
        }

        return $this->operand->key;
    }
}
