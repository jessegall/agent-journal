<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ShellAdmission as ShellAdmissionContract;
use App\Access\Dtos\AccessAdmissionResult;
use App\Access\Dtos\AccessAdmissionResultRefusal;
use App\Access\Dtos\AdmittedRun;
use App\Access\Dtos\ClassFact;
use App\Access\Exceptions\ClassificationUnavailable;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Dtos\AgentText;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Declarations\Data\VerificationContract;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\RunAdmission;
use App\Processes\Dtos\ShellTree;
use App\Processes\Dtos\Support\AdmittedRunPlan;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\ShellDialect;
use App\Processes\ForegroundDeadline;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputDiskCapacity;
use App\Processes\RunnerCapability;
use App\Projects\Contracts\CurrentProject;
use App\Projects\SelectedProject;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Sessions\Data\ExecutionPolicy;
use App\Shell\ActiveRuleSet;
use App\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\SegmentClassification;
use App\Shell\Dtos\ShellPermission;
use App\Shell\Enums\AdmissionRefusalCode;
use App\Shell\Enums\OutputRequirement;
use App\Shell\Enums\RequestPauseReason;
use App\Shell\Exceptions\ShellRuleConflict;
use App\Shell\Models\RuleRevision;
use App\States\Data\FactAddress;
use App\States\StackAccess;
use App\States\StackTransaction;
use App\States\WorkInbox;
use App\Support\Resolver\Attributes\Resolver;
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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShellCommandClassificationResolver $classification,

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private TreeParser $syntax,
        private Closure $classifier,
        private OutputPolicy $outputs,
        private CommandPermissionQuery $permissions,
        private VerificationTiming $timing,
        private ActiveRuleSet $rules,
        private RunnerCapability $runner,
        private CurrentActor $actors,
        private CommandBus $commands,
        private OutputDiskCapacity $capacity,
        private SelectedProject $selected,
        private StackTransaction $transaction,
        private CurrentProject $currentProject,
        private ForegroundDeadline $deadline,
        private StackAccess $stack,
        private WorkInbox $workInbox,

    ) {}

    public function admit(
        string $line,
        ShellDialect $dialect,
        ExecutionContext $context,
        string $requestKey,
    ): AccessAdmissionResult {
        $tree = $this->syntax->parse($line, $dialect);

        $admitting = $context;

        if ($this->currentProject->selection()->isForUnassignedAgent()) {
            $sessionId = $this->stack->target()->sessionId;

            if (! $this->runsInSeparateContainer($sessionId)) {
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
        $previousRun = $this->run->forAdmission($actor, $requestKey)->optional()->resolve();

        if ($previousRun->isDefined()) {
            return $this->repeated($previousRun->get(), $tree, $line, $admitting, $actor);
        }

        return $this->classifyAndAdmit($tree, $admitting, $actor, $requestKey);
    }

    /**
     * The first reason any segment of the line may not run, in the order the design checks them, or none.
     */
    private function firstRefusal(
        ShellTree $tree,
        Classification $classification,
        ActorReference $actor,
    ): AccessAdmissionResultRefusal|null {
        $unknown = $this->unknownRefusal($tree, $classification);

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

        if (! $this->capacity->hasCapacity()) {
            return $this->refusal(
                AdmissionRefusalCode::RunnerUnavailable,
                $tree,
                AgentText::of('core.shell.disk_full'),
                $freeDisk,
            );
        }

        if ($this->hasNoTimedCapacity($classification)) {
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
     * The refusal of a segment whose full output an agent in scratch would keep, which needs a project, or none: a segment
     * no rule knows runs, as an unknown command its agent classifies afterwards.
     */
    private function unknownRefusal(ShellTree $tree, Classification $classification): AccessAdmissionResultRefusal|null
    {
        foreach ($classification->segments as $segment) {
            if ($this->needsAssignedProject($segment)) {
                $reason = AgentText::of('core.shell.output_needs_project');

                return $this->needsProject(AdmissionRefusalCode::CommandRefused, $tree, $segment, $reason);
            }
        }

        return null;
    }

    /**
     * The refusal of the first segment the actor's permissions do not admit, or of a verification outside its phase's
     * time, or none.
     */
    private function refusedOrMistimed(
        ShellTree $tree,
        Classification $classification,
        ActorReference $actor,
    ): AccessAdmissionResultRefusal|null {
        $permissions = $this->permissions->forActor($actor);

        foreach ($classification->segments as $segment) {
            $refusal = $this->permissionRefusal($permissions, $tree, $classification, $segment);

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
     * The refusal of a segment an agent with no project cannot run, with the reason the project is needed.
     */
    private function needsProject(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        SegmentClassification $segment,
        AgentText $reason,
    ): AccessAdmissionResultRefusal {
        return $this->segmentRefusal($code, $tree, $segment, $reason, AgentText::of('core.shell.choose_project'));
    }

    private function permissionRefusal(
        ShellPermission $permissions,
        ShellTree $tree,
        Classification $classification,
        SegmentClassification $segment,
    ): AccessAdmissionResultRefusal|null {
        $argv = $classification->argvOf($segment);
        $classes = $classification->classesOf($segment);

        if ($permissions->admits($classes, $argv)) {
            return null;
        }

        $code = $permissions->isInvocationRefused($argv)
            ? AdmissionRefusalCode::CommandRefused
            : AdmissionRefusalCode::ClassRefused;

        $classes = implode(', ', $classes->values());

        $reason = AgentText::of('core.shell.not_permitted', ['classes' => $classes]);

        return $this->segmentRefusal($code, $tree, $segment, $reason, AgentText::of('core.shell.ask_owner'));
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
        foreach ($classification->segments as $segment) {
            if ($this->needsNoReaderApproval($segment)) {
                continue;
            }

            $operation = $segment->contracts[0]->operation;

            $bindingDigest = hash('sha256', $operation);

            $this->commands->run(new OpenShellRequestCommand(
                operation: $operation,
                bindingDigest: $bindingDigest,
                line: $tree->source,
                workingFolder: $context->workingFolder,
                reason: RequestPauseReason::ReaderRequired,
            ));
        }
    }

    private function hasApprovedReader(SegmentClassification $segment): bool
    {
        return $segment->contracts !== [] && array_all($segment->contracts, $this->hasApprovedRevision(...));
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
        ShellPermission $policy,
    ): ProcessRun {
        $projectId = $this->currentProject->selection()->isForUnassignedAgent() ? null : $this->selected->find()->id;
        $sourceDigest = hash('sha256', $tree->source);
        $unclassified = $this->unclassifiedPrograms($classification);
        $inboxAddress = $this->inboxAddress();

        return ProcessRun::create($actor, new RunAdmission(
            new AdmittedRunPlan(
                $requestKey,
                RunMode::Normal,
                $plan,
                $sourceDigest,
                $this->rules->registry()->revision(),
                "{$policy->source}@{$policy->revision}",
                $context->workingFolder,
            ),
            $projectId,
            $tree->dialect,
            $classification->waitDecision(),
            $this->deadline->seconds(),
            unclassifiedPrograms: $unclassified,
            inboxAddress: $inboxAddress,
        ));
    }

    /**
     * The inbox an agent works in when it asks for the run.
     */
    private function inboxAddress(): FactAddress|null
    {
        if ($this->actors->startProfileAuthority()->isEmpty()) {
            return null;
        }

        return $this->workInbox->addressOf($this->stack->target());
    }

    /**
     * The programs of the segments no rule knows that the agent's project has not classified yet; an agent with no
     * project classifies nothing.
     *
     * @return list<string>
     */
    private function unclassifiedPrograms(Classification $classification): array
    {
        if ($this->currentProject->selection()->isForUnassignedAgent()) {
            return [];
        }

        $unknown = array_filter($classification->segments, $this->isUnknownProgram(...));
        $programs = array_values(array_unique(array_map($this->programOf(...), $unknown)));

        return array_values(array_diff($programs, $this->classification->classifiedAmong($programs)->resolve()));
    }

    private function isUnknownProgram(SegmentClassification $segment): bool
    {
        return ! $segment->isKnown() && $segment->program !== null;
    }

    private function programOf(SegmentClassification $segment): string
    {
        assert($segment->program !== null);

        return $segment->program->family;
    }

    private function admitted(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
        ActorReference $actor,
        string $requestKey,
    ): AccessAdmissionResult {
        $plan = ExecutionPlan::ofLine($tree);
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
            $previousRun = $this->run->forAdmission($actor, $requestKey)->one()->resolve();

            return $this->repeated($previousRun, $tree, $tree->source, $context, $actor);
        }

        $run = $this->runOf($stored, $plan, $tree, $actor, array_values(array_unique($references)));

        return AccessAdmissionResult::allowed($run, $stored->id);
    }

    /**
     * The same request key answers the admission it already made, unless the line, its dialect or the folder it runs
     * in differs, or the run went stale.
     */
    private function repeated(
        ProcessRun $previousRun,
        ShellTree $tree,
        string $line,
        ExecutionContext $context,
        ActorReference $actor,
    ): AccessAdmissionResult {
        $isSameCall = hash_equals($previousRun->source_digest, hash('sha256', $line))
            && $previousRun->dialect === $tree->dialect
            && $previousRun->working_folder === $context->workingFolder;

        if (! $isSameCall) {
            $reason = AgentText::of('core.shell.key_reused');

            return $this->refused(AdmissionRefusalCode::RuleRevisionChanged, $tree, $reason, $this->newKey());
        }

        if ($previousRun->isStale()) {
            $agentText = AgentText::of('core.shell.run_stale', ['reason' => $previousRun->stale_reason]);

            return $this->refused(
                AdmissionRefusalCode::RuleRevisionChanged,
                $tree,
                $agentText,
                $this->newKey(),
            );
        }

        $run = $this->runOf($previousRun, $previousRun->plan, $tree, $actor, []);

        return AccessAdmissionResult::allowed($run, $previousRun->id);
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

    private function runsInSeparateContainer(string $sessionId): bool
    {
        $frozen = AgentSessionResolver::one($sessionId)->resolve()->frozen_policy;

        return $frozen->isDefined() && $frozen->get()->runsInSeparateContainer();
    }

    private function refusal(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        AgentText $reason,
        AgentText $correction,
    ): AccessAdmissionResultRefusal {
        return AccessAdmissionResultRefusal::of($code, $tree->root, $tree->source, $reason, $correction);
    }

    private function segmentRefusal(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        SegmentClassification $segment,
        AgentText $reason,
        AgentText $correction,
    ): AccessAdmissionResultRefusal {
        $source = $tree->textOf($segment->nodeIn($tree)->range);

        return AccessAdmissionResultRefusal::of($code, $segment->node, $source, $reason, $correction);
    }

    private function refused(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        AgentText $reason,
        AgentText $correction,
    ): AccessAdmissionResult {
        return AccessAdmissionResult::refused($this->refusal($code, $tree, $reason, $correction));
    }

    private function failed(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        ClassificationUnavailable|ShellRuleConflict $failure,
    ): AccessAdmissionResult {
        return AccessAdmissionResult::refused($this->unreadable($code, $tree, $failure));
    }

    private function unreadable(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        ClassificationUnavailable|ShellRuleConflict $failure,
    ): AccessAdmissionResultRefusal {
        return $this->refusal($code, $tree, $failure->reason, AgentText::of('core.shell.retry_when_readable'));
    }

    private function newKey(): AgentText
    {
        return AgentText::of('core.shell.new_key');
    }

    private function classifyAndAdmit(
        ShellTree $tree,
        ExecutionContext $admitting,
        ActorReference $actor,
        string $requestKey,
    ): AccessAdmissionResult {
        try {
            // Made here, inside the try: making the classifier reads the project rules, and an unreadable rule store
            // refuses the line instead of failing the admission itself.
            $classification = ($this->classifier)()->classify($tree, $admitting);
            $refusal = $this->firstRefusal($tree, $classification, $actor);
        } catch (ClassificationUnavailable $unavailable) {
            return $this->failed(AdmissionRefusalCode::ClassificationUnavailable, $tree, $unavailable);
        } catch (ShellRuleConflict $conflict) {
            return $this->failed(AdmissionRefusalCode::RuleConflict, $tree, $conflict);
        }

        if ($refusal !== null) {
            return AccessAdmissionResult::refused($refusal);
        }

        return $this->admitted($tree, $classification, $admitting, $actor, $requestKey);
    }

    private function hasNoTimedCapacity(\App\Shell\Dtos\Classification $classification): bool
    {
        return $classification->waitDecision()->isTimed() && ! $this->capacity->hasKnownCapacity();
    }

    private function needsAssignedProject(\App\Shell\Dtos\SegmentClassification $segment): bool
    {
        return $segment->outputRequirement() === OutputRequirement::Full
            && $this->currentProject->selection()->isForUnassignedAgent();
    }

    private function needsNoReaderApproval(\App\Shell\Dtos\SegmentClassification $segment): bool
    {
        return $segment->outputRequirement() !== OutputRequirement::Full || $this->hasApprovedReader($segment);
    }
}
