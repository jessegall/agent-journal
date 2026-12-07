<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Enums\ScriptOperandType;
use App\Scripts\Contracts\InstructionRefusalCheck;
use App\Scripts\Dtos\ObjectRead;
use App\Scripts\Enums\LogicOperator;

/**
 * A condition an instruction tests: one script object or trigger field.
 */
final class BooleanOperand extends ScriptCondition
{
    public function __construct(
        public readonly string $object,
        public readonly string $member,
        public readonly bool $isNegated,
        public readonly ScriptComparison|null $comparison = null,
    ) {
        $this->type = ScriptOperandType::Condition;
    }

    public function label(): string
    {
        $subject = "{$this->object}.{$this->member}";
        $label = $this->comparison === null ? $subject : $subject.' '.$this->comparison->label();

        if ($this->isNegated) {
            return LogicOperator::Not->value.' '.$label;
        }

        return $label;
    }

    public function reads(): iterable
    {
        yield $this;
    }

    public function isTriggerField(): bool
    {
        return $this->object === 'event' || $this->object === 'hook';
    }

    public function evaluate(callable $read): ObjectRead
    {
        $result = $read($this);

        if ($result->unread !== null) {
            return $result;
        }

        $holds = $result->value === true;

        if ($this->comparison !== null) {
            $holds = $this->comparison->matches($result->value);
        }

        return ObjectRead::value($holds !== $this->isNegated);
    }

    public function refusalFor(
        InstructionRefusalCheck $refusals,
        ProfileDefinition $profile,
        string $keyword,
    ): string|null {
        if ($this->isTriggerField()) {
            return null;
        }

        return $refusals->ofRead($profile, $this->object, $this->member);
    }
}
