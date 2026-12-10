<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Enums\ScriptOperandType;

/**
 * A text an instruction says.
 *
 * @deprecated
 */
final class TextOperand extends ScriptOperand
{
    public function __construct(public readonly string $text)
    {
        $this->type = ScriptOperandType::Text;
    }

    public function label(): string
    {
        return '"'.$this->text.'"';
    }

    public function refusalFor(
        InstructionRefusalValidator $refusals,
        string $keyword,
    ): string|null {
        return $refusals->ofKeyword($keyword);
    }
}
