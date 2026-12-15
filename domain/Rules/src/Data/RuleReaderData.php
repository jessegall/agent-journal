<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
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
        return self::titled($rule->text)
            ->withIcon(Icon::Lines)
            ->withMeta(__('rules.from_rule.with_meta', ['number' => $rule->number]))
            ->withState($rule->status->label(), $rule->status->tone());
    }
}
