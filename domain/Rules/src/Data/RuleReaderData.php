<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Http\Data\RecordReaderData;
use Domain\Rules\Http\RuleAction;
use Domain\Rules\Models\Rule;

/**
 * A rule as the reader beside its list shows it, built from the model.
 */
final class RuleReaderData extends RecordReaderData
{
    /**
     * The rule with its status and its text.
     */
    public static function fromRule(Rule $rule): RecordReaderData
    {
        $reader = self::titled($rule->text)
            ->withMeta("Rule {$rule->number}")
            ->withState($rule->status->label(), $rule->status->tone());

        $actions = RuleAction::offeredFor($rule->status);

        return array_reduce(
            $actions,
            static fn (
                RecordReaderData $reader,
                RuleAction $action,
            ): RecordReaderData => self::withAction($rule, $reader, $action),
            $reader,
        );
    }

    /**
     * The reader with one action of the rule on it.
     */
    private static function withAction(Rule $rule, RecordReaderData $reader, RuleAction $action): RecordReaderData
    {
        return $action->addTo($reader, $rule->id, $rule->number);
    }
}
