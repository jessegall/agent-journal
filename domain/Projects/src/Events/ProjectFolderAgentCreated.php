<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\States\Contracts\OneActorChange;

/**
 * Raised when an agent on the server starts to work in the linked folder of a project.
 */
final readonly class ProjectFolderAgentCreated extends ProjectUpdated implements OneActorChange
{
    public function __construct(string $projectId, int $number, public string $actorId)
    {
        parent::__construct($projectId, $number);
    }
}
