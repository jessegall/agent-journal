<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\ShellCommandEvent;
use App\Shell\Enums\ShellCommandGroup;

/**
 * An agent put a program no rule knows into a group, in one project.
 */
final readonly class ShellCommandClassified implements ShellCommandEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string|null $projectId,
        public string $program,
        public ShellCommandGroup $group,
        public ActorReference $classifiedBy,
    ) {}
}
