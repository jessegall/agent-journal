<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

/**
 * A command a user or an agent gives on one draft.
 */
interface ChangesDraft
{
    /**
     * The draft it is given on.
     */
    public string $draftId {
        get;
    }
}
