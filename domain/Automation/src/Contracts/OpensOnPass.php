<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use Domain\Automation\Data\CheckTriggerData;

/**
 * An action a check runs once its command passes, instead of when it fails. Its command runs read only, and nobody
 * chooses it in a form or a tool.
 */
interface OpensOnPass extends ActsInHome
{
    /**
     * Whether what set up the automation still asks for this command; an automation that is not is deleted unrun.
     */
    public function isStillWanted(string $automationId, string $makerId, CheckTriggerData $check): bool;
}
