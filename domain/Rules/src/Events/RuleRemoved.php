<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Rules\Concerns\ChangesRuleList;

/**
 * A rule stopped holding. Raised once the change has committed.
 *
 * @deprecated
 */
final readonly class RuleRemoved implements ClientUpdate, ListSubjectFact, RuleEvent
{
    use ChangesRuleList;

    public function __construct(public string $ruleId) {}
}
