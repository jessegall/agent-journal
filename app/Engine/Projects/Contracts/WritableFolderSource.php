<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * A domain that mounts folders in an agent's container which others see too, and says whether one can be written.
 */
interface WritableFolderSource
{
    /**
     * Whether a folder mounted for the actor from outside its container is writable, its own or one beside it.
     */
    public function mountsWritableFolderFor(Actor $actor): bool;
}
