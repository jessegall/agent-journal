<?php

declare(strict_types=1);

namespace App\Values;

use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\Processes\Values\WaitDecision;

/**
 * What a run is admitted with: its key, mode, project, the line's digest and dialect, the rule and policy revisions it
 * was judged under, the folder it runs in, its execution plan, why it was asked for and the user a request on an
 * agent's behalf entitles to its outcome.
 */
final readonly class RunAdmission
{
    public function __construct(
        public string $admissionId,
        public RunMode $mode,
        public string|null $projectId,
        public string $sourceDigest,
        public ShellDialect $dialect,
        public string $registryRevision,
        public string $policyRevision,
        public string $workingFolder,
        public ExecutionPlan $plan,
        // Whether the run may go on past the foreground deadline, and the deadline in seconds admitted with it.
        public WaitDecision $wait,
        public int $foregroundSeconds,
        public RunRequestIntent $intent = RunRequestIntent::ExplicitRequest,
        // The user a request made on an agent's behalf entitles to the run's outcome, when it names one.
        public string|null $outcomeUserId = null,
    ) {}
}
