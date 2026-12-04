<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Processes\Data\ClassificationRuleRowData;
use App\Shell\Models\ClassificationRule;

/**
 * @extends Resolver<list<ClassificationRuleRowData>>
 */
final class ShellRequestRulesResolver extends Resolver
{
    private const int RULE_LIMIT = 200;

    public function resolve(): array
    {
        $rules = ClassificationRule::query()->limit(self::RULE_LIMIT)->get()->map(ClassificationRuleRowData::fromRule(...));

        return array_values($rules->all());
    }
}
