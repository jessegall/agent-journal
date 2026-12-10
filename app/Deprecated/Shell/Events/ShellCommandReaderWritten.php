<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Contracts\ShellCommandEvent;

/**
 * An agent wrote the reader of a classified program, in one project.
 *
 * @deprecated
 */
final readonly class ShellCommandReaderWritten implements ShellCommandEvent
{
    public function __construct(public string|null $projectId, public string $program, public ActorReference $writer) {}
}
