<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Dtos\ExecutionContext;
use App\Deprecated\Processes\Dtos\RunAdmission;
use App\Deprecated\Processes\Dtos\Support\AdmittedRunPlan;
use App\Deprecated\Processes\Dtos\WaitDecision;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Exceptions\PhaseTimingRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\Data\ShellRule;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Dtos\PermitLimit;
use App\Deprecated\Shell\Dtos\PermittedLine;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Shell\Exceptions\EvidencePermitRefused;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\ShellRequest;
use App\Deprecated\Support\Time\Dtos\TimingVerdict;

/**
 * Issues evidence permits for known command lines and turns a used permit into an evidence-only run: the line is
 * classified again, keeps its full output and never answers the agent. The run's admission id is the permit's, so a
 * second start of the permit fails on that key.
 *
 * @deprecated
 */
trait IssuesEvidenceRuns
{
    /**
     * @throws EvidencePermitRefused
     */
    private function issueEvidencePermit(
        Project $project,
        string $line,
        string $workingFolder,
        ActorReference $runner,
        PermitLimit $limits,
    ): EvidencePermit {
        $permitted = $this->permittedLine($line, $workingFolder, $runner, []);

        return $project->createEvidencePermit($permitted, $runner, $limits, null, []);
    }

    /**
     * The permit for one sample of a request's exact line, classified with the declaration the owner approved for
     * sampling and run by the actor who opened the request, under the sample limits.
     *
     * @throws EvidencePermitRefused
     */
    private function issueSamplePermit(ShellRequest $request, ShellRule $proposed): EvidencePermit
    {
        $permitted = $this->permittedLine(
            $request->source_line,
            $request->working_folder,
            $request->actor(),
            [$proposed],
        );

        return $request->project->createEvidencePermit($permitted,
            $request->actor(),
            PermitLimit::forSample(),
            $request,
            [$proposed]);
    }

    /**
     * The evidence run of a permit, started once: the same request id returns the run it already made; a fresh start
     * checks the runner's current permissions on every classified segment first, so a permit issued before the runner's
     * authority narrowed starts nothing.
     *
     * @throws EvidencePermitRefused
     */
    private function startEvidenceRun(EvidencePermit $permit, ActorReference $runner, string $requestId): ProcessRun
    {
        $classification = $this->classifyEvidenceLine(
            $permit->source_line,
            $permit->working_folder,
            $permit->candidate_rules->items(),
        );

        $permit->assertUsable($requestId, $this->classificationDigestOf($classification));

        if ($permit->wasStartedBy($requestId)) {
            return ProcessRunResolver::one($permit->process_run_id)->acrossActors()->acrossProjects()->resolve();
        }

        $this->checkedClassification(
            $permit->source_line,
            $permit->working_folder,
            $runner,
            $permit->candidate_rules->items(),
        );

        $this->assertCanStart($classification);

        $plan = $this->planner->plan($classification->tree, $classification);

        return $this->recordEvidenceRun($runner, $permit, $plan, $requestId);
    }

    /**
     * @param  list<ShellRule>  $candidates
     *
     * @throws EvidencePermitRefused
     */
    private function checkedClassification(
        string $line,
        string $workingFolder,
        ActorReference $runner,
        array $candidates,
    ): Classification {
        $classification = $this->classifyEvidenceLine($line, $workingFolder, $candidates);

        if (! $classification->isKnown()) {
            throw EvidencePermitRefused::unknown();
        }

        $permissions = $this->commandPermissions->forActor($runner);

        foreach ($classification->segments as $segment) {
            if (! $permissions->admits($classification->requiredClasses(), $classification->argvOf($segment))) {
                throw EvidencePermitRefused::beyondRole();
            }
        }

        return $classification;
    }

    /**
     * @param  list<ShellRule>  $candidates
     *
     * @throws EvidencePermitRefused
     */
    private function permittedLine(
        string $line,
        string $workingFolder,
        ActorReference $runner,
        array $candidates,
    ): PermittedLine {
        $classification = $this->checkedClassification($line, $workingFolder, $runner, $candidates);
        $classes = array_map(fn ($class) => $class->value, $classification->requiredClasses()->classes);

        return new PermittedLine($line, $workingFolder, $this->classificationDigestOf($classification), $classes);
    }

    /**
     * @param  list<ShellRule>  $candidates
     *
     * @throws EvidencePermitRefused
     */
    private function classifyEvidenceLine(string $line, string $workingFolder, array $candidates): Classification
    {
        $tree = $this->syntax->parse($line, ShellDialect::Bash);

        if ($tree->outcome !== ParseOutcome::Complete) {
            throw EvidencePermitRefused::unknown();
        }

        $classifier = array_reduce(
            $candidates,
            fn (CommandClassifier $known, ShellRule $rule) => $known->withCandidate($rule),
            $this->classifier,
        );

        return $classifier->classify($tree, ExecutionContext::inFolder($workingFolder));
    }

    private function classificationDigestOf(Classification $classification): string
    {
        return hash('sha256', json_encode($classification->summary(), JSON_THROW_ON_ERROR));
    }

    private function assertCanStart(Classification $classification): void
    {
        $hasVerification = $classification->hasVerification();
        $timing = $hasVerification ? $this->verificationTiming->forCaller() : TimingVerdict::allowed();

        if (! $timing->isAllowed()) {
            throw PhaseTimingRefused::by($timing, $this->texts);
        }

        $verdict = $this->outputPolicy->validate($classification);

        if (! $verdict->isAllowed()) {
            throw EvidencePermitRefused::changed();
        }
    }

    private function recordEvidenceRun(
        ActorReference $runner,
        EvidencePermit $permit,
        ExecutionPlan $plan,
        string $requestId,
    ): ProcessRun {
        $run = ProcessRun::create($runner, new RunAdmission(
            new AdmittedRunPlan(
                "evidence-{$permit->id}",
                RunMode::Evidence,
                $plan,
                $permit->source_digest,
                $permit->classification_digest,
                'evidence-permit',
                $permit->working_folder,
            ),
            $permit->project_id,
            ShellDialect::Bash,
            WaitDecision::outsideAgentCall(),
            0,
            RunRequestIntent::ScheduledVerification,
        ));

        $permit->consume($requestId, $run);

        return $run;
    }
}
