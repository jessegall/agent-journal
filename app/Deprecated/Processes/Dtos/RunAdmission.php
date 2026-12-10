<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Concerns\IncludesAdmittedRunPlan;
use App\Deprecated\Processes\Dtos\Support\AdmittedRunPlan;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\States\Data\FactAddress;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\WaitDecision;

/**
 * What a run is admitted with: its key, mode, project, the line's digest and dialect, the rule and policy revisions it
 * was judged under, the folder it runs in, its execution plan, why it was asked for and the user a request on an
 * agent's behalf entitles to its outcome.
 *
 * @deprecated
 */
final class RunAdmission extends Dto
{
    use IncludesAdmittedRunPlan;

    /**
     * @param  WaitDecision  $wait  Whether the run may go on past the foreground deadline, and the deadline in seconds
     *                              admitted with it.
     * @param  string|null  $outcomeUserId  The user a request made on an agent's behalf entitles to the run's outcome,
     *                                      when it names one.
     * @param  list<string>  $unclassifiedPrograms  The programs of the segments no rule knows that the project has not
     *                                              classified, which the agent then classifies.
     * @param  FactAddress|null  $inboxAddress  The inbox the agent was working in when it asked for the run.
     */
    public function __construct(
        #[Hidden]
        public readonly AdmittedRunPlan $admission,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly ShellDialect $dialect,
        public readonly WaitDecision $wait,
        public readonly int $foregroundSeconds,
        public readonly RunRequestIntent $intent = RunRequestIntent::ExplicitRequest,
        #[Ulid]
        public readonly string|null $outcomeUserId = null,
        public readonly array $unclassifiedPrograms = [],
        public readonly FactAddress|null $inboxAddress = null,
    ) {}
}
