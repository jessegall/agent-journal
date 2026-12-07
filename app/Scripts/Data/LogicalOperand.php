<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Enums\ScriptOperandType;
use App\Scripts\Contracts\InstructionRefusalCheck;
use App\Scripts\Dtos\ObjectRead;
use App\Scripts\Enums\LogicOperator;
use Spatie\LaravelData\Attributes\DataCollectionOf;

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

    public function refusalFor(InstructionRefusalCheck $refusals, ProfileDefinition $profile, string $keyword): string|null
    {
        foreach ($this->terms as $term) {
            $refusal = $term->refusalFor($refusals, $profile, $keyword);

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

            if ($result->value === $isOr) {
                return $result;
            }
        }

        return ObjectRead::value(! $isOr);
    }
}
