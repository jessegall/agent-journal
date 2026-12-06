<?php

declare(strict_types=1);

namespace Domain\Rules\Contracts;

use Domain\Rules\Data\RuleList;
use Domain\Rules\Data\RuleView;
use Domain\Rules\Dtos\RuleDetail;
use Domain\Rules\Dtos\RuleListSelection;
use Domain\Rules\Exceptions\RuleMissing;
use PhpOption\Option;

/**
 * One page of rules for whoever acts in this request, with the selected rule; every agent and the user read every rule.
 */
interface RuleRepository
{
    /**
     * The rules that match the filters.
     */
    public function list(RuleListSelection $filters): RuleList;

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
    public function rule(string $ruleId): RuleDetail;

    /**
     * How many rules hold now.
     */
    public function activeCount(): int;
}
