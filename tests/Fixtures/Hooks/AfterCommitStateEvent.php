<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;

/**
 * An event whose payload can name a stack independently of the admitted scope.
 */
final readonly class AfterCommitStateEvent implements Event
{
    use DefersUntilCommit;

    public function __construct(public StackTarget $claimedTarget) {}
}
