<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\CreationOptionData;
use Domain\Automation\Contracts\CheckRunner;
use Domain\Automation\Contracts\RunsReadOnly;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Enums\CheckStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the installed runner that owns a check's target.
 */
#[Scoped]
final readonly class CheckRunnerRegistry
{
    public function __construct(private Journal $journal, private CheckExecutions $executions) {}

    /**
     * Whether the check's target is available to this actor.
     */
    public function allows(Actor $actor, CheckTriggerData $check): bool
    {
        $target = $check->targetReference();

        return $this->allowsTarget($actor, $target);
    }

    /**
     * Whether the actor can run in a current or previously recorded target.
     */
    public function allowsTarget(Actor $actor, RecordReference $target): bool
    {
        return $this->for($target)->filter(static fn (CheckRunner $runner): bool => $runner->allows($actor, $target))
            ->isDefined();
    }

    /**
     * The name of what the check runs in or as.
     *
     * @param  RecordReference  $target
     * @return Option<string>
     */
    public function nameOf(RecordReference $target): Option
    {
        return $this->for($target)->flatMap(static fn (CheckRunner $runner): Option => $runner->nameOf($target));
    }

    /**
     * The permitted folders where a check may run.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $home
     * @return list<CreationOptionData>
     */
    public function choices(Actor $actor, RecordReference $home): array
    {
        $choices = [];

        foreach ($this->all() as $runner) {
            array_push($choices, ...$runner->choices($actor, $home));
        }

        return $choices;
    }

    /**
     * The folder that belongs to the home record itself; none when it has none.
     *
     * @param  Actor  $actor
     * @param  RecordReference  $home
     * @return Option<CreationOptionData>
     */
    public function ownChoice(Actor $actor, RecordReference $home): Option
    {
        foreach ($this->all() as $runner) {
            foreach ($runner->ownChoice($actor, $home) as $choice) {
                return new Some($choice);
            }
        }

        return new None();
    }

    /**
     * Runs the command through the target's owner.
     */
    public function run(Actor $actor, CheckTriggerData $check): CheckResultData
    {
        foreach ($this->executions->reserve($check) as $attempt) {
            return $this->runReserved($actor, $check, $attempt);
        }

        return CheckResultData::alreadyRunning();
    }

    /**
     * Runs the reserved check once for its attempt.
     */
    public function runReserved(Actor $actor, CheckTriggerData $check, string $attempt): CheckResultData
    {
        if (! $this->executions->begin($check, $attempt)) {
            return CheckResultData::alreadyRunning();
        }

        try {
            $target = $check->targetReference();
            $runner = $this->for($target)->getOrThrow(new AuthorizationException());

            return $runner->run($actor, $target, $check->command);
        } finally {
            $this->executions->finish($check, $attempt);
        }
    }

    /**
     * Runs the reserved check once, on a folder it can only read.
     */
    public function runReservedReadOnly(Actor $actor, CheckTriggerData $check, string $attempt): CheckResultData
    {
        if (! $this->executions->begin($check, $attempt)) {
            return CheckResultData::alreadyRunning();
        }

        try {
            $target = $check->targetReference();
            $runner = $this->for($target)->getOrThrow(new AuthorizationException());

            if (! $runner instanceof RunsReadOnly || ! $runner->canRunReadOnly($target)) {
                return CheckResultData::from([
                    'status' => CheckStatus::CouldNotRun,
                    'reason' => __('automation.check.reason.not_read_only'),
                ]);
            }

            return $runner->runReadOnly($actor, $target, $check->command);
        } finally {
            $this->executions->finish($check, $attempt);
        }
    }

    /**
     * Runs the command through the target's owner on a folder it can only read.
     */
    public function runReadOnly(Actor $actor, CheckTriggerData $check): CheckResultData
    {
        foreach ($this->executions->reserve($check) as $attempt) {
            return $this->runReservedReadOnly($actor, $check, $attempt);
        }

        return CheckResultData::alreadyRunning();
    }

    /**
     * The owner of a target when installed.
     *
     * @param  RecordReference  $target
     * @return Option<CheckRunner>
     */
    private function for(RecordReference $target): Option
    {
        foreach ($this->all() as $runner) {
            if ($runner->serves($target)) {
                return new Some($runner);
            }
        }

        return new None();
    }

    /**
     * The installed providers.
     *
     * @return list<CheckRunner>
     */
    private function all(): array
    {
        return $this->journal->extensions()->implementing(CheckRunner::class)->make();
    }
}
