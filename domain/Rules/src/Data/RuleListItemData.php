<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Rules\Models\Rule;

/**
 * A rule as an item of its list, built from the model.
 */
final class RuleListItemData extends ListPageItemData
{
    /**
     * The rule as an item of the rules list, linking to its page.
     */
    public static function fromRule(Rule $rule): ListPageItemData
    {
        $href = route('rules.show', $rule->id);
        $line = "Rule {$rule->number} · {$rule->status->label()}";

        return self::of($rule->id, $rule->text, Icon::Lines, $href)->withLine($line);
    }
}
