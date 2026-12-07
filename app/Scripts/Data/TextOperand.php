<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Enums\ScriptOperandType;
use App\Scripts\Contracts\InstructionRefusalCheck;

/**
 * A text an instruction says.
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
        InstructionRefusalCheck $refusals,
        ProfileDefinition $profile,
        string $keyword,
    ): string|null {
        return $refusals->ofKeyword($profile, $keyword);
    }
}
