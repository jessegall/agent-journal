<?php

declare(strict_types=1);

namespace App\Support\Files\Contracts;

use App\Scripts\Data\WorkspaceReadReference;
use App\States\Data\WorkReference;
use App\Support\ActorReference;
use App\Support\Files\Data\WorkspaceFacts;

interface WorkspaceReader
{
    /**
     * What the actor's workspace for the work holds at the read the reference names: whether it is there, clean and at
     * which commit.
     */
    public function read(ActorReference $actor, WorkReference $work, WorkspaceReadReference $reference): WorkspaceFacts;
}
