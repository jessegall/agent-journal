<?php

declare(strict_types=1);

namespace Domain\Rules\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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
        $line = __('rules.list_item.from_rule.line', [
            'number' => $rule->number,
            'label' => $rule->status->label(),
        ]);

        $item = self::atRoute($rule->id, $rule->text, Icon::Lines, 'rules.show')->withLine($line);

        return $item->withIconStatus($rule->status->iconStatus(), $rule->status->label());
    }
}
