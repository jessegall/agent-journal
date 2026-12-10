<?php

declare(strict_types=1);

namespace App\Shell\Commands\ClassifyShellCommand;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Enums\ShellCommandGroup;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent puts a program no rule knows, which it ran, into a group: a test, a build, a check or an ordinary tool.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(ClassifyShellCommandHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Create)]
final readonly class ClassifyShellCommandCommand extends ShellCommand
{
    public function __construct(public ShellCommandGroup $group, public string $program, public ProjectSelection $projects) {}
}
