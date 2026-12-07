<?php

declare(strict_types=1);

namespace App\Support\Files\Contracts;

use App\Actors\ActorReference;
use App\Support\Files\Dtos\WorkspaceReadReference;
use App\States\Dtos\WorkReference;
use App\Support\Files\Dtos\WorkspaceFact;

interface WorkspaceReader
{
    /**
     * What the actor's workspace for the work holds at the read the reference names: whether it is there, clean and at
     * which commit.
     */
    public function read(ActorReference $actor, WorkReference $work, WorkspaceReadReference $reference): WorkspaceFact;
}
