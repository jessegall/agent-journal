<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * A state that may be switched off, so a push of it is refused while it is. It answers from the views it captured
 * when it was built: no I/O, no side effects, the same answer each time for one frame, and an error stays an error
 * rather than becoming false.
 *
 * @deprecated
 */
interface ConditionalState
{
    /**
     * Whether states of this type may go on a stack now.
     */
    public function isEnabled(): bool;
}
