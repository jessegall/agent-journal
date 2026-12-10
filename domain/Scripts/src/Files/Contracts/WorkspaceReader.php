<?php

declare(strict_types=1);

namespace Domain\Scripts\Files\Contracts;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\Support\Files\Dtos\WorkspaceReadReference;
use Domain\Scripts\Files\Dtos\WorkspaceFact;

/**
 * @deprecated
 */
interface WorkspaceReader
{
    /**
     * What the actor's workspace for the work holds at the read the reference names: whether it is there, clean and at
     * which commit.
     */
    public function read(ActorReference $actor, WorkReference $work, WorkspaceReadReference $reference): WorkspaceFact;
}
