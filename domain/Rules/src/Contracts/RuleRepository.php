<?php

declare(strict_types=1);

namespace Domain\Rules\Contracts;

use Domain\Rules\Data\RuleList;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Dtos\RuleDetails;
use Domain\Rules\Dtos\RuleFilters;
use Domain\Rules\Exceptions\RuleMissing;
use PhpOption\Option;

/**
 * One page of rules for whoever acts in this request, with the selected rule; every agent and the user read every rule.
 */
interface RuleRepository
{
    public const int PER_PAGE = RuleFilters::PAGE_SIZE;

    /**
     * The rules that match the filters.
     */
    public function list(RuleFilters $filters): RuleList;

    /**
     * The rule as a list shows it, none when it is gone.
     *
     * @return Option<RuleView>
     */
    public function view(string $ruleId): Option;

    /**
     * Whether a rule waits for review.
     */
    public function isAwaitingReview(): bool;

    /**
     * @throws RuleMissing
     */
    public function rule(string $ruleId): RuleDetails;

    /**
     * How many rules hold now.
     */
    public function activeCount(): int;
}
