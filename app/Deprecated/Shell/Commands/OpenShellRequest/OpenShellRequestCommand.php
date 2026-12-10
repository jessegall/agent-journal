<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\OpenShellRequest;

use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * An agent or a user opens the request that holds a command the journal will not run yet, or gets the open request
 * for the same project, actor, operation and binding back, so a retry makes no second one.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class OpenShellRequestCommand extends ShellCommand
{
    public function __construct(
        public RequestPauseReason $reason,
        public string $operation,
        public string $bindingDigest,
        public string $line,
        public string $workingFolder,
        public string $projectSelectionKey,
    ) {}
}
