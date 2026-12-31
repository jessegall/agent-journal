<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A command that starts an agent, or work that can start one, other than as a child agent dispatched by its parent.
 */
interface StartsOutsideDispatch
{
    /**
     * Whether this call of the command does so.
     */
    public function startsOutsideDispatch(): bool;
}
