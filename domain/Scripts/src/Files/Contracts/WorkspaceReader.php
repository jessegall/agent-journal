<?php

declare(strict_types=1);

namespace Domain\Scripts\Files\Contracts;

use App\Actors\ActorReference;
use App\States\Dtos\WorkReference;
use Domain\Scripts\Files\Dtos\WorkspaceFact;
use App\Support\Files\Dtos\WorkspaceReadReference;

interface WorkspaceReader
{
    /**
     * What the actor's workspace for the work holds at the read the reference names: whether it is there, clean and at
     * which commit.
     */
    public function read(ActorReference $actor, WorkReference $work, WorkspaceReadReference $reference): WorkspaceFact;
}
