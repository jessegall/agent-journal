<?php

declare(strict_types=1);

namespace Domain\Rules\Contracts;

use App\Http\Components\Collection\LayoutRowData;
use Domain\Rules\Exceptions\RuleMissing;
use Domain\Rules\Values\RuleDetails;
use Domain\Rules\Values\RuleFilters;
use Domain\Rules\Values\RuleList;

/**
 * One page of rules for whoever acts in this request, with the selected rule; every agent and the user read every rule.
 */
interface RuleResolver
{
    public const int PER_PAGE = RuleFilters::PAGE_SIZE;

    /**
     * The rules that match the filters.
     */
    public function list(RuleFilters $filters): RuleList;

    /**
     * The rows shown in the window for these filters.
     *
     * @return list<LayoutRowData>
     */
    public function preview(RuleFilters $filters, int $limit): array;

    /**
     * @throws RuleMissing
     */
    public function rule(string $ruleId): RuleDetails;

    /**
     * How many rules hold now.
     */
    public function activeCount(): int;
}
