<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * The stack as one answering state may change it: remove itself.
 *
 * @deprecated
 */
interface StackEditor
{
    /**
     * Takes the state that answers the current hook off the stack.
     */
    public function popReplyState(): void;
}
