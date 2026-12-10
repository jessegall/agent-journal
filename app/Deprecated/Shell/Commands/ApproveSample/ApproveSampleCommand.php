<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveSample;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A project owner approves one evidence sample of a request's exact line under its proposed declaration; the answer
 * is the one-use permit the request's actor runs it with.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ApproveSampleCommand extends ShellCommand
{
    public function __construct(
        public string $shellRequestId,
        public int $expectedRevision,
        public string $commandDigest,
    ) {}
}
