<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\PrepareProfileStop;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Processes\Dtos\StopPreparationRequest;
use App\States\Engine\Dtos\StepOutcome;
use App\Support\Files\Dtos\WorkspaceReadReference;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\ContinuedRunResolver;
use Domain\Profiles\Resolvers\NextRunSequenceResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Scripts\Contracts\ScriptValidator as ScriptValidatorContract;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\Instruction;
use Domain\Scripts\Data\ScriptHandler;
use Domain\Scripts\Dtos\CompiledSource;
use Domain\Scripts\Dtos\RunContext;
use Domain\Scripts\Dtos\ScriptContext;
use Domain\Scripts\Support\ObjectReader;
use Domain\Scripts\Support\ScriptExecution;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use PhpOption\Option;

/**
 * Runs the STOP handler of the profile's script for one stop, one run per stop, replaying the steps it recorded so
 * none runs twice: a script that falls through admits the stop to the final checks, and a YIELD or failure hands it
 * back. Three returns on an unchanged workspace, or changed definitions, hold the work.
 */
final readonly class PrepareProfileStopHandler extends ProfileCommandHandler
{
    /**
     * How many returns in a row on an unchanged workspace hold the work.
     */
    public const int UNCHANGED_RETURN_LIMIT = 3;

    public const string TRIGGER = 'STOP';

    private const string ENTRY_READ = 'entry';

    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(ProfileResolver::WITH_KEY, 'request.profileKey')]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ScriptValidatorContract $validations,
        private ScriptKeywordRegistry $keywords,
        private ObjectReader $reader,
        private AgentTextRenderer $texts,

    ) {}

    public function handle(PrepareProfileStopCommand $command): ProfileRun
    {
        $request = $command->request;

        $script = $this->profile->resolve()->scriptAt($request->startRevision);

        $continued = ContinuedRunResolver::of($request->actor, $request->work, $request->trigger)->resolve();

        $run = $continued->getOrCall(fn (): ProfileRun => $this->newRun($request, $script->compiled->definitionDigest));

        if ($run->status->isUnfinished()) {
            $this->continueRun($run, $script, $request);
        }

        return $run;
    }

    private function newRun(StopPreparationRequest $request, string $definitionDigest): ProfileRun
    {
        $sequence = NextRunSequenceResolver::of($request->actor, $request->work)->resolve();

        return ProfileRun::create(
            $request->actor,
            $request->work,
            $request->profileKey,
            $request->startRevision,
            $definitionDigest,
            $request->trigger,
            $sequence,
        );
    }

    private function continueRun(ProfileRun $run, CompiledSource $script, StopPreparationRequest $request): void
    {
        $driver = $this->currentDriver($script);

        if ($driver->isEmpty()) {
            $this->hold($run, AgentText::of('core.stop.definitions_changed'), $run->unchanged_returns);

            return;
        }

        $this->go($run, $driver->get(), $request);
    }

    /**
     * The script compiled under the definitions registered now, when that gives the driver it was activated with;
     * a definition that changed or is no longer available gives none.
     *
     * @return Option<CompiledScript>
     */
    private function currentDriver(CompiledSource $script): Option
    {
        $current = $this->validations->validate($script->source)->compiled;

        return Option::fromValue($current)->filter(
            fn (CompiledScript $driver) => $driver->definitionDigest === $script->compiled->definitionDigest,
        );
    }

    private function go(ProfileRun $run, CompiledScript $driver, StopPreparationRequest $request): void
    {
        if ($run->generation === null) {
            $entry = $this->context($run, $request, self::ENTRY_READ);
            $generation = $this->reader->read('workspace', 'generation', $entry);

            if ($generation->unread !== null) {
                $run->suspendOn(0);

                return;
            }

            $run->startOn((int) $generation->value);
        }

        $unchanged = $run->unchangedPrevious();
        $held = $unchanged->filter(fn (ProfileRun $previous) => $previous->status === ProfileRunStatus::Held);

        if ($held->isDefined()) {
            $run->finish(ProfileRunStatus::Held, (string) $held->get()->message, $held->get()->unchanged_returns);

            return;
        }

        $this->walk($run, $driver, $request, $unchanged);
    }

    /**
     * Takes the handler's steps from its entry, each recorded once, then finishes the run by where the steps ended.
     *
     * @param  Option<ProfileRun>  $unchanged  the run before this one, when the workspace has not changed since
     */
    private function walk(
        ProfileRun $run,
        CompiledScript $driver,
        StopPreparationRequest $request,
        Option $unchanged,
    ): void {
        $handler = $driver->handlers[self::TRIGGER];
        $instructions = $driver->instructions;
        $next = $handler->entry;
        $evidence = '';

        while (isset($instructions[$next])) {
            $instruction = $instructions[$next];
            $step = "{$run->id}:{$next}";
            $outcome = $run->outcomeOf($step)->getOrCall(fn () => $this->take($instruction, $run, $request, $next));

            if ($outcome->status->isUnresolved()) {
                $run->suspendOn($instruction->source->line);

                return;
            }

            if (! $run->hasRecordedStep($step)) {
                $run->createProfileStepResult($step, $outcome);
            }

            $evidence = (string) $outcome->evidence;
            $next = $instruction->successors[(string) $outcome->port];
        }

        $this->finish($run, $handler, $next, $evidence, $unchanged);
    }

    /**
     * @param  Option<ProfileRun>  $unchanged
     */
    private function finish(
        ProfileRun $run,
        ScriptHandler $handler,
        string $next,
        string $evidence,
        Option $unchanged,
    ): void {
        if ($this->hasReachedScriptEnd($next, $handler)) {
            $run->finish(ProfileRunStatus::FinalVerifications, '', 0);

            return;
        }

        $unchangedReturns = $unchanged
            ->map(fn (ProfileRun $previous) => $previous->unchanged_returns + 1)
            ->getOrElse(1);

        if ($unchangedReturns >= self::UNCHANGED_RETURN_LIMIT) {
            $reason = AgentText::of('core.stop.unchanged_returns', ['evidence' => $evidence]);
            $this->hold($run, $reason, $unchangedReturns);

            return;
        }

        $run->finish(ProfileRunStatus::Returned, $evidence, $unchangedReturns);
    }

    private function take(
        Instruction $instruction,
        ProfileRun $run,
        StopPreparationRequest $request,
        string $instructionId,
    ): StepOutcome {
        $context = $this->context($run, $request, $instructionId);

        $execution = new ScriptExecution(
            $this->reader,
            $context,
            $request->access,
            "{$run->id}:{$instructionId}",
            $this->texts,
        );

        return $this->keywords->statementFor($instruction->keyword)->execute($instruction, new RunContext($execution));
    }

    /**
     * Holds the work for the reason given.
     */
    private function hold(ProfileRun $run, AgentText $reason, int $unchangedReturns): void
    {
        $run->finish(ProfileRunStatus::Held, $this->texts->render($reason), $unchangedReturns);
    }

    private function hasReachedScriptEnd(string $next, ScriptHandler $handler): bool
    {
        return $next === $handler->policy->fallthrough;
    }

    private function context(ProfileRun $run, StopPreparationRequest $request, string $read): ScriptContext
    {
        return new ScriptContext(
            $request->actor,
            $request->work,
            $run->trigger_reference,
            new WorkspaceReadReference("{$run->id}:{$read}"),
        );
    }
}
