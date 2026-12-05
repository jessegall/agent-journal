<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Data\Attributes\Rules\ExternalId;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\States\Data\FactAddress;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What a run is admitted with: its key, mode, project, the line's digest and dialect, the rule and policy revisions it
 * was judged under, the folder it runs in, its execution plan, why it was asked for and the user a request on an
 * agent's behalf entitles to its outcome.
 */
final class RunAdmission extends Dto
{
    /**
     * @param  list<string>  $unclassifiedPrograms
     */
    public function __construct(
        #[ExternalId('the caller')]
        public readonly string $admissionId,
        public readonly RunMode $mode,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $sourceDigest,
        public readonly ShellDialect $dialect,
        public readonly string $registryRevision,
        public readonly string $policyRevision,
        public readonly string $workingFolder,
        public readonly ExecutionPlan $plan,
        // Whether the run may go on past the foreground deadline, and the deadline in seconds admitted with it.
        public readonly WaitDecision $wait,
        public readonly int $foregroundSeconds,
        public readonly RunRequestIntent $intent = RunRequestIntent::ExplicitRequest,
        // The user a request made on an agent's behalf entitles to the run's outcome, when it names one.
        #[Ulid]
        public readonly string|null $outcomeUserId = null,
        // The programs of the segments no rule knows that the project has not classified, which the agent then classifies.
        public readonly array $unclassifiedPrograms = [],
        // The conversation the agent was working in when it asked for the run, where the run is shown.
        public readonly FactAddress|null $conversation = null,
    ) {}
}
