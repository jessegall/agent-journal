<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * The owner refused a proposed rule. Raised once the change has committed.
 */
final readonly class RuleRefused implements ClientUpdate, RuleEvent
{
    use DefersUntilCommit;

    public function __construct(public string $ruleId) {}
}
