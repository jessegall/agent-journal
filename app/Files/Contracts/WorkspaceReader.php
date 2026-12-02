<?php

declare(strict_types=1);

namespace App\Files\Contracts;

use App\Projects\Data\WorkspaceFacts;
use App\Projects\Data\WorkspaceReadReference;
use App\States\Data\WorkReference;
use App\Support\ActorReference;

interface WorkspaceReader
{
    /**
     * What the actor's workspace for the work holds at the read the reference names: whether it is there, clean and at
     * which commit.
     */
    public function read(ActorReference $actor, WorkReference $work, WorkspaceReadReference $reference): WorkspaceFacts;
}
