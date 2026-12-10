<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Concerns;

use App\Deprecated\Access\Dtos\AccessAdmissionResult;
use App\Deprecated\Access\Dtos\AccessAdmissionResultRefusal;
use App\Deprecated\Access\Dtos\AdmittedRun;
use App\Deprecated\Access\Dtos\ClassFact;
use App\Deprecated\Access\Dtos\ShellRunAdmission;
use App\Deprecated\Access\Exceptions\ClassificationUnavailable;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Declarations\Data\VerificationContract;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\RunAdmission;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Dtos\Support\AdmittedRunPlan;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Concerns\ResolvesAgentProjects;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Processes\AdmittedRunResolver;
use App\Deprecated\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Deprecated\Sessions\Data\ExecutionPolicy;
use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use App\Deprecated\Shell\Concerns\ResolvesProjectRules;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\SegmentClassification;
use App\Deprecated\Shell\Dtos\ShellPermission;
use App\Deprecated\Shell\Enums\AdmissionRefusalCode;
use App\Deprecated\Shell\Enums\OutputRequirement;
use App\Deprecated\Shell\Enums\RequestPauseReason;
use App\Deprecated\Shell\Exceptions\ShellRuleConflict;
use App\Deprecated\Shell\Models\RuleRevision;
use App\Deprecated\States\Data\FactAddress;

/**
 * Admits an actor's shell line to run, in the order the design checks it, and writes the admitted run; the reader
 * requests its checks still need are given back for the handler to open. RecordProcessRunHandler shows what it takes.
 *
 * @deprecated
 */
trait AdmitsShellRuns
{
    use ResolvesAgentProjects;
    use ResolvesProjectRules;

    /**
     * Admits the actor's shell line to run, or refuses it; a request key answers once for its own actor in the
     * selected project, and another's same key is its own.
     */
    private function admitShellRun(
        ActorReference $actor,
        string $line,
        ExecutionContext $context,
        string $requestKey,
        string $projectSelectionKey,
    ): ShellRunAdmission {
        $tree = $this->syntax->parse($line, $context->dialect);

        $admitting = $context;

        if ($this->isAgentWithoutProject($actor)) {
            $sessionId = $this->stack->target()->sessionId;

            if (! $this->runsInSeparateContainer($sessionId)) {
                $refused = $this->refused(
                    AdmissionRefusalCode::RunnerUnavailable,
                    $tree,
                    AgentText::of('core.shell.no_project_on_host'),
                    AgentText::of('core.shell.choose_project'),
                );

                return ShellRunAdmission::decided($refused);
            }

            $admitting = $context->inScratch(ExecutionPolicy::SCRATCH_FOLDER);
        }

        $previousRun = AdmittedRunResolver::of($actor, $requestKey)->resolve();

        if ($previousRun->isDefined()) {
            $repeated = $this->repeated($previousRun->get(), $tree, $line, $admitting, $actor);

            return ShellRunAdmission::decided($repeated);
        }

        return $this->classifyAndAdmit($tree, $admitting, $actor, $requestKey, $projectSelectionKey);
    }

    /**
     * The first reason any segment of the line may not run, in the order the design checks them, or none.
     */
    private function firstRefusal(
        ShellTree $tree,
        Classification $classification,
        ActorReference $actor,
    ): AccessAdmissionResultRefusal|null {
        $unknown = $this->unknownRefusal($tree, $classification, $actor);

        if ($unknown !== null) {
            return $unknown;
        }

        if (! $this->outputs->validate($classification)->isAllowed()) {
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
     * The refusal of a segment whose full output an agent in scratch would keep, which needs a project, or none: a
     * segment no rule knows runs, as an unknown command its agent classifies afterwards.
     */
    private function unknownRefusal(
        ShellTree $tree,
        Classification $classification,
        ActorReference $actor,
    ): AccessAdmissionResultRefusal|null {
        foreach ($classification->segments as $segment) {
            if ($this->needsAssignedProject($segment, $actor)) {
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
     * request opened by the handler, or the open one kept, so its agent proposes and proves a reader for it through its
     * tools.
     *
     * @return list<OpenShellRequestCommand>
     */
    private function readerRequestsOf(
        ShellTree $tree,
        Classification $classification,
        ExecutionContext $context,
        string $projectSelectionKey,
    ): array {
        $requests = [];

        foreach ($classification->segments as $segment) {
            if ($this->needsNoReaderApproval($segment)) {
                continue;
            }

            $operation = $segment->contracts[0]->operation;

            $bindingDigest = hash('sha256', $operation);

            $requests[] = new OpenShellRequestCommand(
                operation: $operation,
                bindingDigest: $bindingDigest,
                line: $tree->source,
                workingFolder: $context->workingFolder,
                reason: RequestPauseReason::ReaderRequired,
                projectSelectionKey: $projectSelectionKey,
            );
        }

        return $requests;
    }

    private function hasApprovedReader(SegmentClassification $segment): bool
    {
        return $segment->contracts !== [] && array_all($segment->contracts, $this->hasApprovedRevision(...));
    }

    private function hasApprovedRevision(VerificationContract $contract): bool
    {
        $revisions = $this->approvedRevisionsFor($contract->operation);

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
        string $projectSelectionKey,
    ): ProcessRun {
        $projectId = $this->isAgentWithoutProject($actor) ? null : $this->project->selectedBy($projectSelectionKey)->resolve()->get()->id;
        $sourceDigest = hash('sha256', $tree->source);
        $unclassified = $this->unclassifiedPrograms($classification, $actor);
        $inboxAddress = $this->inboxAddress();

        return ProcessRun::create($actor, new RunAdmission(
            new AdmittedRunPlan(
                $requestKey,
                RunMode::Normal,
                $plan,
                $sourceDigest,
                $this->projectRuleRegistry()->revision(),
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
    private function unclassifiedPrograms(Classification $classification, ActorReference $actor): array
    {
        if ($this->isAgentWithoutProject($actor)) {
            return [];
        }

        $unknown = array_filter($classification->segments, $this->isUnknownProgram(...));
        $programs = array_values(array_unique(array_map($this->programOf(...), $unknown)));

        $classified = ShellCommandClassificationResolver::classifiedAmong($programs)->resolve();

        return array_values(array_diff($programs, $classified));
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
        string $projectSelectionKey,
    ): ShellRunAdmission {
        $plan = ExecutionPlan::ofLine($tree);
        $requests = $this->readerRequestsOf($tree, $classification, $context, $projectSelectionKey);
        $policy = $this->permissions->forActor($actor);
        $references = array_map(fn (ClassFact $fact) => $fact->origin->reference(), $classification->facts());

        // Two first admissions of one key at once write one run: the bus runs the one that loses the insert again,
        // and it answers the other's run.
        $stored = $this->createdRun($actor, $requestKey, $tree, $classification, $context, $plan, $policy, $projectSelectionKey);
        $run = $this->runOf($stored, $plan, $tree, $actor, array_values(array_unique($references)));
        $allowed = AccessAdmissionResult::allowed($run, $stored->id);

        return new ShellRunAdmission($allowed, $requests);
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
     * The admission decided as a failure of the classification or the rules.
     */
    private function failedAdmission(
        AdmissionRefusalCode $code,
        ShellTree $tree,
        ClassificationUnavailable|ShellRuleConflict $failure,
    ): ShellRunAdmission {
        $failed = $this->failed($code, $tree, $failure);

        return ShellRunAdmission::decided($failed);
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
        string $projectSelectionKey,
    ): ShellRunAdmission {
        try {
            // Made here, inside the try: making the classifier reads the project rules, and an unreadable rule store
            // refuses the line instead of failing the admission itself.
            $classification = ($this->classifier)()->classify($tree, $admitting);
            $refusal = $this->firstRefusal($tree, $classification, $actor);
        } catch (ClassificationUnavailable $unavailable) {
            return $this->failedAdmission(AdmissionRefusalCode::ClassificationUnavailable, $tree, $unavailable);
        } catch (ShellRuleConflict $conflict) {
            return $this->failedAdmission(AdmissionRefusalCode::RuleConflict, $tree, $conflict);
        }

        if ($refusal !== null) {
            $refused = AccessAdmissionResult::refused($refusal);

            return ShellRunAdmission::decided($refused);
        }

        return $this->admitted($tree, $classification, $admitting, $actor, $requestKey, $projectSelectionKey);
    }

    private function hasNoTimedCapacity(Classification $classification): bool
    {
        return $classification->waitDecision()->isTimed() && ! $this->capacity->hasKnownCapacity();
    }

    private function needsAssignedProject(SegmentClassification $segment, ActorReference $actor): bool
    {
        return $segment->outputRequirement() === OutputRequirement::Full && $this->isAgentWithoutProject($actor);
    }

    private function needsNoReaderApproval(SegmentClassification $segment): bool
    {
        return $segment->outputRequirement() !== OutputRequirement::Full || $this->hasApprovedReader($segment);
    }
}
