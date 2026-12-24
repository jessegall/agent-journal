<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Bus\Contracts\Job;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Dto\Execution;

/**
 * Requests work on a particular actor's stack before it can produce a receipt.
 */
interface DeferredAction extends Action
{
    /**
     * The actor whose stack may resume the run.
     */
    public function actorId(ActionData $action): string;

    /**
     * Gives the pending run to its actor.
     */
    public function request(Execution $execution, int $version): Job;
}
