<?php

declare(strict_types=1);

namespace App\Engine\Goals\Contracts;

/**
 * A goal that can stop being needed before it is finished.
 */
interface ConditionalGoal
{
    /**
     * Whether it is still to be done.
     */
    public function isNeeded(): bool;
}
