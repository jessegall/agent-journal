<?php

declare(strict_types=1);

namespace App\Processes;

use App\Access\OutputPolicy;
use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Dtos\ExecutionContext;
use App\Processes\Dtos\RunAdmission;
use App\Processes\Dtos\Support\AdmittedRunPlan;
use App\Processes\Dtos\WaitDecision;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\Processes\Exceptions\PhaseTimingRefused;
use App\Processes\Models\ProcessRun;
use App\Projects\SelectedProject;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\Data\ShellRule;
use App\Shell\Dtos\Classification;
use App\Shell\Dtos\PermitLimit;
use App\Shell\Dtos\PermittedLine;
use App\Shell\Enums\ParseOutcome;
use App\Shell\Exceptions\EvidencePermitRefused;
use App\Shell\Models\EvidencePermit;
use App\Shell\Models\ShellRequest;
use App\States\StackTransaction;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;
use App\Support\Time\Dtos\TimingVerdict;

/**
 * Issues evidence permits for known command lines and turns a used permit into an evidence-only run: the line is
 * classified again, keeps its full output and never answers the agent. The run's admission id is the permit's, so a
 * second start of the permit fails on that key.
 */
final readonly class EvidenceRunIssuer
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private TreeParser $syntax,
        private CommandClassifier $classifier,
        private ExecutionPlanner $planner,
        private OutputPolicy $outputs,
        private CommandPermissionQuery $permissions,
        private SelectedProject $projects,
        private VerificationTiming $timing,
        private AgentTextRenderer $texts,
        private StackTransaction $transaction,

    ) {}

    /**
     * @throws EvidencePermitRefused
     */
    public function issue(
        string $line,
        string $workingFolder,
        ActorReference $runner,
        PermitLimit $limits,
    ): EvidencePermit {
        $permitted = $this->permitted($line, $workingFolder, $runner, []);

        return EvidencePermit::create($this->projects->find(), $permitted, $runner, $limits, null, []);
    }

    /**
     * The permit for one sample of a request's exact line, classified with the declaration the owner approved for
     * sampling and run by the actor who opened the request, under the sample limits.
     *
     * @throws EvidencePermitRefused
     */
    public function issueForRequest(ShellRequest $request, ShellRule $proposed): EvidencePermit
    {
        $permitted = $this->permitted($request->source_line, $request->working_folder, $request->actor(), [$proposed]);

        return EvidencePermit::create(
            $request->project,
            $permitted,
            $request->actor(),
            PermitLimit::forSample(),
            $request,
            [$proposed],
        );
    }

    /**
     * The evidence run of a permit, started once: the same request id returns the run it already made; a fresh start
     * checks the runner's current permissions on every classified segment first, so a permit issued before the runner's
     * authority narrowed starts nothing.
     *
     * @throws EvidencePermitRefused
     */
    public function start(EvidencePermit $permit, ActorReference $runner, string $requestId): ProcessRun
    {
        $classification = $this->classify(
            $permit->source_line,
            $permit->working_folder,
            $permit->candidate_rules->items(),
        );

        $permit->assertUsable($runner, $requestId, $this->digestOf($classification));

        if ($permit->wasStartedBy($requestId)) {
            return $this->run->forAnyoneWithId($permit->process_run_id)->one()->resolve();
        }

        $this->checkedClassification(
            $permit->source_line,
            $permit->working_folder,
            $runner,
            $permit->candidate_rules->items(),
        );

        $this->assertCanStart($classification);

        $plan = $this->planner->plan($classification->tree, $classification);

        // The run and the permit it consumes are written together, in the unit of the caller or in one of their own.
        return $this->transaction->run(fn (): ProcessRun => self::recordEvidenceRun($runner, $permit, $plan, $requestId));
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
        $classification = $this->classify($line, $workingFolder, $candidates);

        if (! $classification->isKnown()) {
            throw EvidencePermitRefused::unknown();
        }

        $permissions = $this->permissions->forActor($runner);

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
    private function permitted(
        string $line,
        string $workingFolder,
        ActorReference $runner,
        array $candidates,
    ): PermittedLine {
        $classification = $this->checkedClassification($line, $workingFolder, $runner, $candidates);
        $classes = array_map(fn ($class) => $class->value, $classification->requiredClasses()->classes);

        return new PermittedLine($line, $workingFolder, $this->digestOf($classification), $classes);
    }

    /**
     * @param  list<ShellRule>  $candidates
     *
     * @throws EvidencePermitRefused
     */
    private function classify(string $line, string $workingFolder, array $candidates): Classification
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

    private function digestOf(Classification $classification): string
    {
        return hash('sha256', json_encode($classification->summary(), JSON_THROW_ON_ERROR));
    }

    private function assertCanStart(Classification $classification): void
    {
        $timing = $classification->hasVerification() ? $this->timing->forCaller() : TimingVerdict::allowed();

        if (! $timing->isAllowed()) {
            throw PhaseTimingRefused::by($timing, $this->texts);
        }

        $verdict = $this->outputs->check($classification);

        if (! $verdict->isAllowed()) {
            throw EvidencePermitRefused::changed();
        }
    }

    private static function recordEvidenceRun(ActorReference $runner, EvidencePermit $permit, ExecutionPlan $plan, string $requestId): ProcessRun
    {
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
            RunRequestIntent::ScheduledCheck,
        ));

        $permit->consume($requestId, $run);

        return $run;
    }
}
