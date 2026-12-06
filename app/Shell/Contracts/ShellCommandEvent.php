<?php

declare(strict_types=1);

namespace App\Shell\Contracts;

use App\Shell\Events\ShellEvent;
use App\Shell\ShellEntity;

/**
 * Something that happened to one shell command line the agent ran: its classification or the reader written for it.
 */
interface ShellCommandEvent extends ShellEntity, ShellEvent
{
    public string|null $projectId { get; }

    public string $program { get; }
}
