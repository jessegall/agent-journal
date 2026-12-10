<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Actors\ActorReference;
use App\Processes\Contracts\ProcessRunEvent;

/**
 * A run was admitted with segments no rule knows that the project has not classified: the programs of those segments.
 *
 * @deprecated
 */
final readonly class UnknownShellCommandAdmitted implements ProcessEvent, ProcessRunEvent
{
    /**
     * @param  list<string>  $programs
     */
    public function __construct(public string $runId, public ActorReference $owner, public array $programs) {}
}
