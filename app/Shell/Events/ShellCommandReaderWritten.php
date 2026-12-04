<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\ShellCommandEvent;

/**
 * An agent wrote the reader of a classified program, in one project.
 */
final readonly class ShellCommandReaderWritten implements ShellCommandEvent
{
    use DefersUntilCommit;

    public function __construct(public string|null $projectId, public string $program, public ActorReference $writer) {}
}
