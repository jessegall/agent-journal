<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Shell\Contracts\ShellCommandEvent;
use App\Deprecated\Shell\Enums\ShellCommandGroup;

/**
 * An agent put a program no rule knows into a group, in one project.
 *
 * @deprecated
 */
final readonly class ShellCommandClassified implements ShellCommandEvent
{
    public function __construct(
        public string|null $projectId,
        public string $program,
        public ShellCommandGroup $group,
        public ActorReference $classifiedBy,
    ) {}
}
