<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Processes\Data\ClassificationRuleListItemData;
use App\Deprecated\Shell\Models\ClassificationRule;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<list<ClassificationRuleListItemData>>
 */
#[Scoped]
final class ShellRequestRuleItemsDataResolver extends PageDataResolver
{
    private const int RULE_LIMIT = 200;

    protected function resolveValue(): array
    {
        $rules = ClassificationRule::query()
            ->limit(self::RULE_LIMIT)
            ->get()
            ->map(ClassificationRuleListItemData::fromRule(...));

        return array_values($rules->all());
    }
}
