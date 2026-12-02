<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use RuntimeException;

/**
 * A message about a delegated job was refused: only the child's session bound to the job writes its progress and
 * its report.
 */
final class SubagentMessageRefused extends RuntimeException implements CommandRefusal
{
    public static function notBoundToJob(string $jobId): self
    {
        return new self("Your session does not work on job {$jobId}, so it cannot write about it.");
    }

    public static function jobEnded(string $agentId): self
    {
        return new self("Agent {$agentId}'s delegated work has ended: its messages are kept to read.");
    }

    public static function nestedJobsOpen(string $jobId): self
    {
        return new self("Job {$jobId} still has jobs you delegated under it: wait for them or stop them before you report.");
    }

    public static function notYourJob(string $jobId): self
    {
        return new self("Job {$jobId} is not one you delegated.");
    }
}
