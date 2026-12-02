<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Enums\DiagnosticCode;
use App\Scripts\Exceptions\ScriptSyntaxError;
use Spatie\LaravelData\Dto;

final class ParsedStatement extends Dto
{
    public function __construct(
        public readonly ScriptKeywordDefinition $keyword,
        public readonly ScriptRange $source,
        public readonly ScriptRange $operandSource,
        public readonly CommandOperand|BooleanOperand|TextOperand|BlockOperand $operand,
    ) {}

    public function commandKey(): string
    {
        if (! $this->operand instanceof CommandOperand) {
            throw ScriptSyntaxError::at(DiagnosticCode::InvalidForm, $this->source, 'Expected a command key.');
        }

        return $this->operand->key;
    }
}
