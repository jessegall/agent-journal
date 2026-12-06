<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Concerns\IncludesAdmittedRunPlan;
use App\Processes\Dtos\Support\AdmittedRunPlan;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\States\Data\FactAddress;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What a run is admitted with: its key, mode, project, the line's digest and dialect, the rule and policy revisions it
 * was judged under, the folder it runs in, its execution plan, why it was asked for and the user a request on an
 * agent's behalf entitles to its outcome.
 */
final class RunAdmission extends Dto
{
    use IncludesAdmittedRunPlan;

    /**
     * @param  list<string>  $unclassifiedPrograms
     */
    public function __construct(
        #[Hidden]
        public readonly AdmittedRunPlan $admission,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly ShellDialect $dialect,
        // Whether the run may go on past the foreground deadline, and the deadline in seconds admitted with it.
        public readonly WaitDecision $wait,
        public readonly int $foregroundSeconds,
        public readonly RunRequestIntent $intent = RunRequestIntent::ExplicitRequest,
        // The user a request made on an agent's behalf entitles to the run's outcome, when it names one.
        #[Ulid]
        public readonly string|null $outcomeUserId = null,
        // The programs of the segments no rule knows that the project has not classified, which the agent then classifies.
        public readonly array $unclassifiedPrograms = [],
        // The inbox the agent was working in when it asked for the run.
        public readonly FactAddress|null $inboxAddress = null,
    ) {}
}
