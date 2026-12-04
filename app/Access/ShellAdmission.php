<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ShellAdmission as ShellAdmissionContract;
use App\Access\Dtos\Admission;
use App\Access\Dtos\AdmissionRefusal;
use App\Access\Dtos\AdmittedRun;
use App\Access\Dtos\ClassFact;
use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Data\AgentText;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Data\ShellTree;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\RunAdmission;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\ExecutionPlanRefused;
use App\Processes\ExecutionPlanner;
use App\Processes\ForegroundDeadline;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputDiskCapacity;
use App\Processes\RunnerCapability;
use App\Projects\Contracts\CurrentProject;
use App\Projects\SelectedProject;
use App\Sessions\Contracts\SessionPolicyReader;
use App\Sessions\Data\ExecutionPolicy;
use App\Shell\ActiveRules;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\PartClassification;
use App\Shell\Dtos\ShellPermissions;
use App\Shell\Enums\AdmissionRefusalCode;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\ShellRuleConflict;
use App\Shell\Models\RuleRevision;
use App\Shell\Models\ShellCommandClassification;
use App\Shell\Models\ShellRequest;
use App\States\StackAccess;
use App\States\StackTransaction;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * The one admission of a shell line: syntax, classification by the project's rules, output visibility, the actor's
 * permissions, phase timing and the reader of every test, check or build, then the runner. The whole line is admitted
 * or refused at once, and a refusal starts nothing.
 */
final readonly class ShellAdmission implements ShellAdmissionContract
{
    /**
     * @param  Closure(): CommandClassifier  $classifier
     */
    public function __construct(
        private TreeParser $syntax,
        private Closure $classifier,
        private OutputPolicy $outputs,
        private CommandPermissionQuery $permissions,
        private VerificationTiming $timing,
        private ActiveRules $rules,
        private ExecutionPlanner $planner,
        private RunnerCapability $runner,
        private CurrentActor $actors,
        private CommandBus $commands,
        private OutputDiskCapacity $capacity,
        private SelectedProject $selected,
        private StackTransaction $transaction,
        private CurrentProject $currentProject,
        private ForegroundDeadline $deadline,
        private StackAccess $stack,
        private SessionPolicyReader $sessionPolicies,
    ) {}

    public function admit(
        string $line,
        ShellDialect $dialect,
        ExecutionContext $context,
        string $requestKey,
    ): Admission {
        $tree = $this->syntax->parse($line, $dialect);

        $admitting = $context;

        if ($this->currentProject->selection()->isForUnassignedAgent()) {
            $sessionId = $this->stack->target()->sessionId;

            if (! $this->runsInOwnContainer($sessionId)) {
                return $this->refused(
                    AdmissionRefusalCode::RunnerUnavailable,
                    $tree,
                    AgentText::of('core.shell.no_project_on_host'),
                    AgentText::of('core.shell.choose_project'),
                );
            }

            $admitting = $context->inScratch(ExecutionPolicy::SCRATCH_FOLDER);
        }

        $actor = $this->actors->actor();
        // A request key answers once for its own actor in the selected project; another's same key is its own.
        $earlier = ProcessRun::query()->ownedBy($actor)->ofAdmission($requestKey)->first();

        if ($earlier !== null) {
            return $this->repeated($earlier, $tree, $line, $admitting, $actor);
        }

        if ($tree->outcome !== ParseOutcome::Complete) {
            $reason = $this->reason($tree);
            $rewrite = AgentText::of('core.shell.rewrite');

            return $this->refused(AdmissionRefusalCode::ofSyntax($tree->outcome), $tree, $reason, $rewrite);
        }

        try {
            // Made here, inside the try: making the classifier reads the project rules, and an unreadable rule store
            // refuses the line instead of failing the admission itself.
            $classification = ($this->classifier)()->classify($tree, $admitting);
            $refusal = $this->firstRefusal($tree, $classification, $admitting, $actor);
        } catch (ClassificationUnavailable $unavailable) {
            return $this->failed(AdmissionRefusalCode::ClassificationUnavailable, $tree, $unavailable);
        } catch (ShellRuleConflict $conflict) {
            return $this->failed(AdmissionRefusalCode::RuleConflict, $tree, $conflict);
        }

        if ($refusal !== null) {
            return Admission::refused($refusal);
        }

        try {
            return $this->admitted($tree, $classification, $admitting, $actor, $requestKey);
        } catch (ExecutionPlanRefused $refused) {
            $correction = AgentText::of('core.shell.dynamic_words');

            return $this->refused(AdmissionRefusalCode::SyntaxUnsupported, $tree, $refused->reason, $correction);
        }
    }

    /**
     * The first reason any part of the line may not run, in the order the design checks them, or none.
     */
    private function firstRefusal(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
        ActorReference $actor,
    ): AdmissionRefusal|null {
        $unknown = $this->unknownRefusal($tree, $classification, $context);

        if ($unknown !== null) {
            return $unknown;
        }

        if (! $this->outputs->check($classification)->isAllowed()) {
            return $this->refusal(
                AdmissionRefusalCode::OutputHidden,
                $tree,
                AgentText::of('core.shell.output_hidden'),
                AgentText::of('core.shell.run_unpiped'),
            );
        }

        $refused = $this->refusedOrMistimed($tree, $classification, $actor);

        if ($refused !== null) {
            return $refused;
        }

        $freeDisk = AgentText::of('core.shell.free_disk');

        if (! $this->capacity->hasRoom()) {
            return $this->refusal(
                AdmissionRefusalCode::RunnerUnavailable,
                $tree,
                AgentText::of('core.shell.disk_full'),
                $freeDisk,
            );
        }

        if ($classification->waitDecision()->isTimed() && ! $this->capacity->hasKnownRoom()) {
            return $this->refusal(
                AdmissionRefusalCode::RunnerUnavailable,
                $tree,
                AgentText::of('core.shell.disk_unknown'),
                $freeDisk,
            );
        }

        if (! $this->runner->isOn()) {
            return $this->refusal(
                AdmissionRefusalCode::RunnerUnavailable,
                $tree,
                AgentText::of('core.shell.host_runs_nothing'),
                AgentText::of('core.shell.use_runner_host'),
            );
        }

        return null;
    }

    /**
     * The refusal of the first part the journal cannot plan, held in a command request, or none: a part no rule knows
     * still runs, as an unknown command its agent classifies afterwards.
     */
    private function unknownRefusal(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
    ): AdmissionRefusal|null {
        foreach ($classification->parts as $part) {
            if ($part->outputRequirement() === OutputRequirement::Full
                && $this->currentProject->selection()->isForUnassignedAgent()) {
                $reason = AgentText::of('core.shell.output_needs_project');

                return $this->needsProject(AdmissionRefusalCode::CommandRefused, $tree, $part, $reason);
            }

            if (! $part->isRunnable()) {
                if ($this->currentProject->selection()->isForUnassignedAgent()) {
                    $reason = AgentText::of('core.shell.unknown_needs_project');

                    return $this->needsProject(AdmissionRefusalCode::CommandUnknown, $tree, $part, $reason);
                }

                $unknown = $this->unknown($tree, $part);

                return $this->held($unknown, $part, $tree, $context, RequestPauseReason::UnknownCommand);
            }
        }

        return null;
    }

    /**
     * The refusal of the first part the actor's permissions do not admit, or of a verification outside its phase's
     * time, or none.
     */
    private function refusedOrMistimed(
        ShellTree $tree,
        Classification $classification,
        ActorReference $actor,
    ): AdmissionRefusal|null {
        $permissions = $this->permissions->forActor($actor);

        foreach ($classification->parts as $part) {
            $refusal = $this->permissionRefusal($permissions, $tree, $classification, $part);

            if ($refusal !== null) {
                return $refusal;
            }
        }

        if (! $classification->hasVerification()) {
            return null;
        }

        $timing = $this->timing->forCaller();

        if (! $timing->isAllowed()) {
            $correction = AgentText::of('core.shell.run_at_phase_end');

            return $this->refusal(AdmissionRefusalCode::PhaseTiming, $tree, $timing->reason(), $correction);
        }

        return null;
    }

    /**
     * The refusal of a part an agent with no project cannot run, with the reason the project is needed.
     */
    private function needsProject(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        PartClassification $part,
        AgentText $reason,
    ): AdmissionRefusal {
        return $this->partRefusal($code, $tree, $part, $reason, AgentText::of('core.shell.choose_project'));
    }

    private function unknown(ShellTree $tree, PartClassification $part): AdmissionRefusal
    {
        if ($part->unresolved === []) {
            $reason = AgentText::of('core.shell.part_unknown');

            return $this->partRefusal(AdmissionRefusalCode::CommandUnknown, $tree, $part, $reason, $this->explain());
        }

        $first = $part->unresolved[0];

        $code = AdmissionRefusalCode::ofUnresolved($first->type);

        return $this->partRefusal($code, $tree, $part, $first->reason, $this->explain());
    }

    private function permissionRefusal(
        ShellPermissions $permissions,
        ShellTree $tree,
        Classification $classification,
        PartClassification $part,
    ): AdmissionRefusal|null {
        $argv = $classification->argvOf($part);
        $classes = $classification->classesOf($part);

        if ($permissions->admits($classes, $argv)) {
            return null;
        }

        $code = $permissions->refusedPatterns->matchesAny($argv)
            ? AdmissionRefusalCode::CommandRefused
            : AdmissionRefusalCode::ClassRefused;

        $classes = implode(', ', $classes->values());

        $reason = AgentText::of('core.shell.not_permitted', ['classes' => $classes]);

        return $this->partRefusal($code, $tree, $part, $reason, AgentText::of('core.shell.ask_owner'));
    }

    /**
     * The refusal with the command request that holds the part's work, opened or reused, and its next step.
     */
    private function held(
        AdmissionRefusal $refusal,
        PartClassification $part,
        ShellTree $tree,
        ExecutionContext $context,
        RequestPauseReason $reason,
    ): AdmissionRefusal {
        $operation = $part->contracts === [] ? $part->program->family ?? 'unknown' : $part->contracts[0]->operation;
        $digest = hash('sha256', $operation);
        $open = new OpenShellRequestCommand($operation, $digest, $tree->source, $context->workingFolder, $reason);
        $request = ShellRequest::query()->findOrFail($this->commands->run($open));

        return $refusal->heldIn($request->id, $request->nextStep->command);
    }

    /**
     * Each test, check or build of the line that no proven reader reads runs all the same, and gets its command
     * request opened, or the open one kept, so its agent proposes and proves a reader for it through its tools.
     */
    private function openReaderRequests(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
    ): void {
        foreach ($classification->parts as $part) {
            if ($part->outputRequirement() !== OutputRequirement::Full || $this->hasApprovedReader($part)) {
                continue;
            }

            $operation = $part->contracts[0]->operation;

            $bindingDigest = hash('sha256', $operation);

            $this->commands->run(new OpenShellRequestCommand(
                $operation,
                $bindingDigest,
                $tree->source,
                $context->workingFolder,
                RequestPauseReason::ReaderRequired,
            ));
        }
    }

    private function hasApprovedReader(PartClassification $part): bool
    {
        return $part->contracts !== [] && array_all($part->contracts, $this->hasApprovedRevision(...));
    }

    private function hasApprovedRevision(VerificationContract $contract): bool
    {
        $revisions = $this->rules->approvedFor($contract->operation);

        return array_any($revisions, fn (RuleRevision $revision) => $revision->reader_approvals->count() > 0);
    }

    private function createdRun(
        ActorReference $actor,
        string $requestKey,
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
        ExecutionPlan $plan,
        ShellPermissions $policy,
    ): ProcessRun {
        $projectId = $this->currentProject->selection()->isForUnassignedAgent() ? null : $this->selected->find()->id;
        $sourceDigest = hash('sha256', $tree->source);
        $unclassified = $this->unclassifiedPrograms($classification);

        return ProcessRun::create($actor, new RunAdmission(
            $requestKey,
            RunMode::Normal,
            $projectId,
            $sourceDigest,
            $tree->dialect,
            $this->rules->registry()->revision(),
            "{$policy->source}@{$policy->revision}",
            $context->workingFolder,
            $plan,
            $classification->waitDecision(),
            $this->deadline->seconds(),
            unclassifiedPrograms: $unclassified,
        ));
    }

    /**
     * The programs of the parts no rule knows that the agent's project has not classified yet; an agent with no
     * project classifies nothing.
     *
     * @return list<string>
     */
    private function unclassifiedPrograms(Classification $classification): array
    {
        if ($this->currentProject->selection()->isForUnassignedAgent()) {
            return [];
        }

        $unknown = array_filter($classification->parts, $this->isUnknownProgram(...));
        $programs = array_values(array_unique(array_map($this->programOf(...), $unknown)));

        return array_values(array_diff($programs, ShellCommandClassification::resolveClassifiedAmong($programs)));
    }

    private function isUnknownProgram(PartClassification $part): bool
    {
        return ! $part->isKnown() && $part->program !== null;
    }

    private function programOf(PartClassification $part): string
    {
        return $part->program->family ?? '';
    }

    private function admitted(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
        ActorReference $actor,
        string $requestKey,
    ): Admission {
        $plan = $this->planner->plan($tree, $classification);
        $this->openReaderRequests($tree, $classification, $context);
        $policy = $this->permissions->forActor($actor);
        $references = array_map(fn (ClassFact $fact) => $fact->origin->reference(), $classification->facts());

        // The admitted run is written in the unit of the hook or command that asks, or in one of its own from a route.
        // Two first admissions of one key at once write one run: the one that loses the insert answers the other's.
        try {
            $stored = $this->transaction->run(
                fn () => $this->createdRun($actor, $requestKey, $tree, $classification, $context, $plan, $policy),
            );
        } catch (UniqueConstraintViolationException) {
            $earlier = ProcessRun::query()->ownedBy($actor)->ofAdmission($requestKey)->sole();

            return $this->repeated($earlier, $tree, $tree->source, $context, $actor);
        }

        $run = $this->runOf($stored, $plan, $tree, $actor, array_values(array_unique($references)));

        return Admission::allowed($run, $stored->id);
    }

    /**
     * The same request key answers the admission it already made, unless the line, its dialect or the folder it runs
     * in differs, or the run went stale.
     */
    private function repeated(
        ProcessRun $earlier,
        ShellTree $tree,
        string $line,
        ExecutionContext $context,
        ActorReference $actor,
    ): Admission {
        $isSameCall = hash_equals($earlier->source_digest, hash('sha256', $line))
            && $earlier->dialect === $tree->dialect
            && $earlier->working_folder === $context->workingFolder;

        if (! $isSameCall) {
            $reason = AgentText::of('core.shell.key_reused');

            return $this->refused(AdmissionRefusalCode::RuleRevisionChanged, $tree, $reason, $this->newKey());
        }

        if ($earlier->isStale()) {
            $agentText = AgentText::of('core.shell.run_stale', ['reason' => $earlier->stale_reason]);

            return $this->refused(
                AdmissionRefusalCode::RuleRevisionChanged,
                $tree,
                $agentText,
                $this->newKey(),
            );
        }

        $run = $this->runOf($earlier, $earlier->plan, $tree, $actor, []);

        return Admission::allowed($run, $earlier->id);
    }

    /**
     * @param  list<string>  $references
     */
    private function runOf(
        ProcessRun $stored,
        ExecutionPlan $plan,
        ShellTree $tree,
        ActorReference $actor,
        array $references,
    ): AdmittedRun {
        $contextDigest = hash('sha256', $stored->working_folder);

        return AdmittedRun::admitted(
            $stored->admission_id,
            $plan,
            $stored->source_digest,
            $contextDigest,
            $stored->registry_revision,
            $stored->policy_revision,
            $references,
            $actor,
            '',
            $tree->source,
            $stored->working_folder,
        );
    }

    private function runsInOwnContainer(string $sessionId): bool
    {
        return $this->sessionPolicies->isFrozenFor($sessionId)
            && $this->sessionPolicies->policyFor($sessionId)->runsInOwnContainer();
    }

    private function refusal(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        AgentText $reason,
        AgentText $correction,
    ): AdmissionRefusal {
        return AdmissionRefusal::of($code, $tree->root, $tree->source, $reason, $correction);
    }

    private function partRefusal(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        PartClassification $part,
        AgentText $reason,
        AgentText $correction,
    ): AdmissionRefusal {
        $source = $tree->textOf($part->nodeIn($tree)->range);

        return AdmissionRefusal::of($code, $part->node, $source, $reason, $correction);
    }

    private function refused(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        AgentText $reason,
        AgentText $correction,
    ): Admission {
        return Admission::refused($this->refusal($code, $tree, $reason, $correction));
    }

    private function failed(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        ClassificationUnavailable|ShellRuleConflict $failure,
    ): Admission {
        return Admission::refused($this->unreadable($code, $tree, $failure));
    }

    private function unreadable(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        ClassificationUnavailable|ShellRuleConflict $failure,
    ): AdmissionRefusal {
        return $this->refusal($code, $tree, $failure->reason, AgentText::of('core.shell.retry_when_readable'));
    }

    private function newKey(): AgentText
    {
        return AgentText::of('core.shell.new_key');
    }

    private function explain(): AgentText
    {
        return AgentText::of('core.shell.explain');
    }

    private function reason(ShellTree $tree): AgentText
    {
        if ($tree->diagnostic !== null) {
            return $tree->diagnostic->reason;
        }

        return AgentText::of('core.shell.unreadable');
    }
}
