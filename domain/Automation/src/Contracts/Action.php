<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Illuminate\Validation\ValidationException;

/**
 * What an automation can do. The domain that owns the subject supplies it, marked with #[ActionKey].
 */
interface Action
{
    /**
     * The words a user chooses the action by.
     */
    public function describe(): ActionDescriptionData;

    /**
     * Refuses values the action cannot work with, as an automation is saved with them.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function assertTakes(array $input): void;

    /**
     * Does the work as the actor who made the automation, inside the transaction that keeps its receipt: a refusal
     * takes back what was done.
     */
    public function perform(Execution $execution): OutcomeData;
}
