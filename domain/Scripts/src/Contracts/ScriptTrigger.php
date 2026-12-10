<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Data\TriggerPolicy;

/**
 * @deprecated
 */
interface ScriptTrigger
{
    /**
     * When a script with this trigger runs.
     */
    public function policy(): TriggerPolicy;
}
