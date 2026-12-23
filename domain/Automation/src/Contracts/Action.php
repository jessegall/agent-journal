<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;

/**
 * What an automation can do. The domain that owns the subject supplies it, marked with #[ActionKey].
 */
interface Action
{
    /**
     * Does the work as the actor who made the automation, inside the transaction that keeps its receipt: a refusal takes
     * back what was done.
     */
    public function perform(Execution $execution): OutcomeData;
}
