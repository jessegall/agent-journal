<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordProcessRun;

use App\Access\Concerns\AdmitsShellRuns;
use App\Access\Dtos\AccessAdmissionResultRefusal;
use App\Access\OutputPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Data\AdmittedProcessRunData;
use App\Processes\Data\ProcessRefusalData;
use App\Processes\Data\RecordedProcessRunData;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\ForegroundDeadline;
use App\Processes\OutputDiskCapacity;
use App\Processes\RunnerCapability;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\ShellRuleRegistry;
use App\States\StackAccess;
use App\States\WorkInbox;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SelectedProjectScope;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use Closure;
use Generator;
use PhpOption\Option;

/**
 * Admits the actor's shell line to run and records the admitted run, opening a reader request for each check no proven
 * reader reads yet; a refused line answers its refusal.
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

        #[Optional, Scoped(new SelectedProjectScope())]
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
        $admission = $this->admitShellRun($actor, $command->line, $context, $command->requestKey);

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
