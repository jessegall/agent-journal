<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Processes\Contracts\StopPlanner;
use App\Processes\Dtos\StopPreparation;
use App\Processes\Dtos\StopPreparationRequest;
use App\States\Engine\Dtos\StepOutcome;
use App\Support\Files\Dtos\WorkspaceReadReference;
use Domain\Profiles\Contracts\ProfileScriptReader;
use Domain\Profiles\Enums\ProfileRunStatus;
use Domain\Profiles\Models\ProfileRun;
use Domain\Profiles\Resolvers\ContinuedRunResolver;
use Domain\Profiles\Resolvers\NextRunSequenceResolver;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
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
 * Prepares a stop by the STOP handler of the profile's script, one run per stop, replaying the steps it recorded so
 * none runs twice: a script that falls through admits the stop to the final checks, and a YIELD or failure hands it
 * back. Three returns on an unchanged workspace, or changed definitions, hold the work.
 */
final readonly class ProfileStopPreparation implements StopPlanner
{
    /**
     * How many returns in a row on an unchanged workspace hold the work.
     */
    public const int UNCHANGED_RETURN_LIMIT = 3;

    private const string TRIGGER = 'STOP';

    private const string ENTRY_READ = 'entry';

    public function __construct(
        private ProfileScriptReader $profiles,
        private ScriptCheckerContract $checks,
        private ScriptKeywordRegistry $keywords,
        private ObjectReader $reader,
        private AgentTextRenderer $texts,
    ) {}

    public function prepare(StopPreparationRequest $request): StopPreparation
    {
        $profile = $request->profileKey;
        $script = $this->profiles->scriptAt($profile, $request->profileRevision);

        if (! $script->handles(self::TRIGGER)) {
            return StopPreparation::finalChecks();
        }

        $continued = ContinuedRunResolver::of($request->actor, $request->work, $request->trigger)->resolve();
        $run = $continued->getOrCall(fn (): ProfileRun => $this->newRun($request, $script->compiled->definitionDigest));

        return $this->continuePreparation($run, $script, $request);
    }

    private function newRun(StopPreparationRequest $request, string $definitionDigest): ProfileRun
    {
        $sequence = NextRunSequenceResolver::of($request->actor, $request->work)->resolve();

        return ProfileRun::create(
            $request->actor,
            $request->work,
            $request->profileKey,
            $request->profileRevision,
            $definitionDigest,
            $request->trigger,
            $sequence,
        );
    }

    /**
     * The script compiled under the definitions registered now, when that gives the driver it was activated with;
     * a definition that changed or is no longer available gives none.
     *
     * @return Option<CompiledScript>
     */
    private function currentDriver(CompiledSource $script): Option
    {
        $current = $this->checks->check($script->source)->compiled;

        return Option::fromValue($current)->filter(
            fn (CompiledScript $driver) => $driver->definitionDigest === $script->compiled->definitionDigest,
        );
    }

    private function go(ProfileRun $run, CompiledScript $driver, StopPreparationRequest $request): StopPreparation
    {
        if ($run->generation === null) {
            $entry = $this->context($run, $request, self::ENTRY_READ);
            $generation = $this->reader->read('workspace', 'generation', $entry);

            if ($generation->unread !== null) {
                return $this->suspend($run, 0);
            }

            $run->startOn((int) $generation->value);
        }

        $unchanged = $run->previous()->filter(fn (ProfileRun $previous) => $previous->generation === $run->generation);

        $held = $unchanged->filter(fn (ProfileRun $previous) => $previous->status === ProfileRunStatus::Held);

        if ($held->isDefined()) {
            $run->finish(ProfileRunStatus::Held, (string) $held->get()->message, $held->get()->unchanged_returns);

            return $this->reply($run, notifiesOwner: false);
        }

        $handler = $driver->handlers[self::TRIGGER];
        $instructions = $driver->instructions;
        $next = $handler->entry;
        $evidence = '';

        while (isset($instructions[$next])) {
            $instruction = $instructions[$next];
            $step = "{$run->id}:{$next}";
            $outcome = $run->outcomeOf($step)->getOrCall(fn () => $this->take($instruction, $run, $request, $next));

            if ($outcome->status->isUnresolved()) {
                return $this->suspend($run, $instruction->source->line);
            }

            if (! $run->hasRecordedStep($step)) {
                $run->createProfileStepResult($step, $outcome);
            }

            $evidence = (string) $outcome->evidence;
            $next = $instruction->successors[(string) $outcome->port];
        }

        if ($this->hasReachedScriptEnd($next, $handler)) {
            $run->finish(ProfileRunStatus::FinalChecks, '', 0);

            return StopPreparation::finalChecks();
        }

        $unchangedReturns = $unchanged
            ->map(fn (ProfileRun $previous) => $previous->unchanged_returns + 1)
            ->getOrElse(1);

        if ($unchangedReturns >= self::UNCHANGED_RETURN_LIMIT) {
            $reason = AgentText::of('core.stop.unchanged_returns', ['evidence' => $evidence]);

            return $this->hold($run, $reason, $unchangedReturns);
        }

        $run->finish(ProfileRunStatus::Returned, $evidence, $unchangedReturns);

        return StopPreparation::returnToActor($evidence);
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
     * Suspends the run on a line: a host read or command is still owed there, or its outcome is not known yet.
     */
    private function suspend(ProfileRun $run, int $line): StopPreparation
    {
        $run->suspendOn($line);

        return StopPreparation::preparing();
    }

    /**
     * Holds the work; the owner is told only when it becomes held, not again while it stays held.
     */
    private function hold(ProfileRun $run, AgentText $reason, int $unchangedReturns): StopPreparation
    {
        $wasHeld = $run->followsHeldRun();
        $run->finish(ProfileRunStatus::Held, $this->texts->render($reason), $unchangedReturns);

        return $this->reply($run, notifiesOwner: ! $wasHeld);
    }

    private function reply(ProfileRun $run, bool $notifiesOwner): StopPreparation
    {
        return match ($run->status) {
            ProfileRunStatus::Running, ProfileRunStatus::Suspended => StopPreparation::preparing(),
            ProfileRunStatus::FinalChecks => StopPreparation::finalChecks(),
            ProfileRunStatus::Returned => StopPreparation::returnToActor((string) $run->message),
            ProfileRunStatus::Held => StopPreparation::held((string) $run->message, $notifiesOwner),
        };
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

    private function continuePreparation(ProfileRun $run, CompiledSource $script, StopPreparationRequest $request): StopPreparation
    {
        if (! $run->status->isUnfinished()) {
            return $this->reply($run, notifiesOwner: false);
        }

        $driver = $this->currentDriver($script);

        if ($driver->isEmpty()) {
            return $this->hold($run, AgentText::of('core.stop.definitions_changed'), $run->unchanged_returns);
        }

        return $this->go($run, $driver->get(), $request);
    }

    private function hasReachedScriptEnd(string $next, ScriptHandler $handler): bool
    {
        return $next === $handler->policy->fallthrough;
    }
}
