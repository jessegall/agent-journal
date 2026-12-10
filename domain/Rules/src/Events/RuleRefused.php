<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Rules\Concerns\ChangesRuleList;

/**
 * The owner refused a proposed rule. Raised once the change has committed.
 *
 * @deprecated
 */
final readonly class RuleRefused implements ClientUpdate, ListSubjectFact, RuleEvent
{
    use ChangesRuleList;

    public function __construct(public string $ruleId) {}
}
