<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\States\ContextAccess;

/**
 * A state or behavior that gives lines at a session start, and says who may read the lines it is about to give.
 */
interface ContextSource
{
    /**
     * Who may read the lines this receiver is about to give.
     */
    public function contextAccess(): ContextAccess;
}
