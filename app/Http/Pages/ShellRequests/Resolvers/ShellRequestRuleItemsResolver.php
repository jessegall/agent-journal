<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Processes\Data\ClassificationRuleListItemData;
use App\Shell\Models\ClassificationRule;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<list<ClassificationRuleListItemData>>
 */
#[Scoped]
final class ShellRequestRuleItemsResolver extends Resolver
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
