<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * The owner approved a proposed rule; it holds from now on. Raised once the change has committed.
 */
final readonly class RuleApproved implements ClientUpdate, RuleEvent
{
    use DefersUntilCommit;

    public function __construct(public string $ruleId) {}
}
