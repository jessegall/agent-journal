<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Data\ProfileDefinition;
use App\Profiles\Enums\ScriptOperandType;
use App\Scripts\Contracts\InstructionRefusals;

/**
 * A condition an instruction tests: a member of a script object, maybe negated.
 */
final class BooleanOperand extends ScriptOperand
{
    public function __construct(
        public readonly string $object,
        public readonly string $member,
        public readonly bool $isNegated,
    ) {
        $this->type = ScriptOperandType::Condition;
    }

    public function label(): string
    {
        if ($this->isNegated) {
            return "NOT {$this->object}.{$this->member}";
        }

        return "{$this->object}.{$this->member}";
    }

    public function refusalFor(
        InstructionRefusals $refusals,
        ProfileDefinition $profile,
        string $keyword,
    ): string|null {
        return $refusals->ofRead($profile, $this->object, $this->member);
    }
}
