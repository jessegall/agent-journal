<?php

declare(strict_types=1);

namespace App\Projects\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Projects\Contracts\ProjectFolderEvent;
use App\Scripts\Contracts\ScriptAvailable;
use DateTimeImmutable;

/**
 * A project's exported folder was prepared and verified, so agents may work in it.
 */
final readonly class ProjectFolderPrepared implements ClientUpdate, ConnectionEvent, ProjectFolderEvent, ScriptAvailable
{
    use DefersUntilCommit;

    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
