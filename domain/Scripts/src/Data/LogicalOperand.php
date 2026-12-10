<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Dtos\ObjectRead;
use Domain\Scripts\Enums\LogicOperator;
use Domain\Scripts\Enums\ScriptOperandType;
use Spatie\LaravelData\Attributes\DataCollectionOf;

/**
 * @deprecated
 */
final class LogicalOperand extends ScriptCondition
{
    /**
     * @param  list<ScriptCondition>  $terms
     */
    public function __construct(
        public readonly LogicOperator $operator,
        #[DataCollectionOf(ScriptCondition::class)]
        public readonly array $terms,
    ) {
        $this->type = ScriptOperandType::Logic;
    }

    public function label(): string
    {
        if ($this->operator === LogicOperator::Not) {
            return $this->operator->value.' ('.$this->terms[0]->label().')';
        }

        $labels = array_map(fn (ScriptCondition $term) => $term->label(), $this->terms);

        return '('.implode(' '.$this->operator->value.' ', $labels).')';
    }

    public function reads(): iterable
    {
        foreach ($this->terms as $term) {
            yield from $term->reads();
        }
    }

    public function evaluate(callable $read): ObjectRead
    {
        $isOr = $this->operator === LogicOperator::Or;

        return $this->evaluateTerms($read, $isOr);
    }

    public function refusalFor(InstructionRefusalValidator $refusals, string $keyword): string|null
    {
        foreach ($this->terms as $term) {
            $refusal = $term->refusalFor($refusals, $keyword);

            if ($refusal !== null) {
                return $refusal;
            }
        }

        return null;
    }

    private function evaluateTerms(callable $read, bool $isOr): ObjectRead
    {
        foreach ($this->terms as $term) {
            $result = $term->evaluate($read);

            if ($result->unread !== null) {
                return $result;
            }

            if ($this->operator === LogicOperator::Not) {
                return ObjectRead::value($result->value !== true);
            }

            if ($this->hasDecidedResult($result, $isOr)) {
                return $result;
            }
        }

        return ObjectRead::value(! $isOr);
    }

    private function hasDecidedResult(ObjectRead $result, bool $isOr): bool
    {
        return $result->value === $isOr;
    }
}
