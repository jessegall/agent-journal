<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Dtos\ObjectRead;
use Domain\Scripts\Enums\LogicOperator;
use Domain\Scripts\Enums\ScriptOperandType;

/**
 * A condition an instruction tests: one script object or trigger field.
 *
 * @deprecated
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

        if ($this->isNegated()) {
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
        InstructionRefusalValidator $refusals,
        string $keyword,
    ): string|null {
        if ($this->isTriggerField()) {
            return null;
        }

        return $refusals->ofRead($this->object, $this->member);
    }

    private function isNegated(): bool
    {
        return (bool) ($this->isNegated);
    }
}
