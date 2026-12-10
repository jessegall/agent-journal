<?php

declare(strict_types=1);

namespace App\Shell\Commands\OpenShellRequest;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * An agent or a user opens the request that holds a command the journal will not run yet, or gets the open request
 * for the same project, actor, operation and binding back, so a retry makes no second one.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(OpenShellRequestHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Execute)]
final readonly class OpenShellRequestCommand extends ShellCommand
{
    public function __construct(
        public RequestPauseReason $reason,
        public string $operation,
        public string $bindingDigest,
        public string $line,
        public string $workingFolder,
        public ProjectSelection $projects,
    ) {}
}
