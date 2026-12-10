<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordProcessRun;

use App\Deprecated\Access\Concerns\AdmitsShellRuns;
use App\Deprecated\Access\Dtos\AccessAdmissionResultRefusal;
use App\Deprecated\Access\OutputPolicy;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery;
use App\Deprecated\Processes\Data\AdmittedProcessRunData;
use App\Deprecated\Processes\Data\ProcessRefusalData;
use App\Deprecated\Processes\Data\RecordedProcessRunData;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\ForegroundDeadline;
use App\Deprecated\Processes\OutputDiskCapacity;
use App\Deprecated\Processes\RunnerCapability;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\States\StackAccess;
use App\Deprecated\States\WorkInbox;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use Closure;
use Generator;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\RecordProcessRun\RecordProcessRunCommand;

/**
 * Admits the actor's shell line to run and records the admitted run, opening a reader request for each check no proven
 * reader reads yet; a refused line answers its refusal.
 *
 * @deprecated
 */
#[Atomic]
final readonly class RecordProcessRunHandler implements CommandHandler
{
    use AdmitsShellRuns;

    /**
     * @param  ProjectResolver<Option<Project>>  $project
     * @param  Closure(): CommandClassifier  $classifier
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private TreeParser $syntax,
        private Closure $classifier,
        private OutputPolicy $outputs,
        private CommandPermissionQuery $permissions,
        private VerificationTiming $timing,
        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
        private RunnerCapability $runner,
        private CurrentActor $actors,
        private OutputDiskCapacity $capacity,
        private ForegroundDeadline $deadline,
        private StackAccess $stack,
        private WorkInbox $workInbox,

    ) {}

    /**
     * @return Generator<int, OpenShellRequestCommand, mixed, RecordedProcessRunData>
     */
    public function handle(RecordProcessRunCommand $command): Generator
    {
        $folder = $command->folder;
        $actor = $command->actor();

        $context = new ExecutionContext($command->dialect, $folder, $folder);
        $admission = $this->admitShellRun($actor, $command->line, $context, $command->requestKey, $command->projectSelectionKey);

        foreach ($admission->readerRequests as $request) {
            yield $request;
        }

        $decision = $admission->result->decision;

        if ($this->isAccessAdmissionResultRefusal($decision)) {
            return RecordedProcessRunData::from([
                'outcome' => ProcessRefusalData::fromAdmissionRefusal($decision, $this->texts),
            ]);
        }

        $run = AdmittedProcessRunData::from(['runId' => $admission->result->runId()]);

        return RecordedProcessRunData::from(['outcome' => $run]);
    }

    /** @phpstan-assert-if-true AccessAdmissionResultRefusal $decision */
    private function isAccessAdmissionResultRefusal(mixed $decision): bool
    {
        return $decision instanceof AccessAdmissionResultRefusal;
    }
}
