<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * A command a user or an agent gives on one automation that stands.
 */
interface ChangesAutomation
{
    /**
     * The automation it is given on.
     */
    public string $automationId {
        get;
    }
}
