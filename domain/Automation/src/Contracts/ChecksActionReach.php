<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use Domain\Automation\Data\ActionData;

/**
 * An action whose reach depends on its saved inputs and maker.
 */
interface ChecksActionReach extends ActsInHome
{
    /**
     * Whether the action involves work outside what the maker can do in its home.
     */
    public function leavesHome(ActionData $action, string $makerId): bool;
}
