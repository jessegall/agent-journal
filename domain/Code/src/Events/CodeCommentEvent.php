<?php

declare(strict_types=1);

namespace Domain\Code\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Projects\Models\Project;

/**
 * A comment on lines of a project's file was written, resolved or put back.
 */
#[PlacedIn(Project::class, 'projectId')]
interface CodeCommentEvent extends BusMessage
{
    public string $projectId { get; }
}
