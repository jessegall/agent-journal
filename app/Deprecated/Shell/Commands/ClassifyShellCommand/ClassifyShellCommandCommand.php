<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ClassifyShellCommand;

use App\Deprecated\Shell\Enums\ShellCommandGroup;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * An agent puts a program no rule knows, which it ran, into a group: a test, a build, a check or an ordinary tool.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ClassifyShellCommandCommand extends ShellCommand
{
    public function __construct(public ShellCommandGroup $group, public string $program, public string $projectSelectionKey) {}
}
