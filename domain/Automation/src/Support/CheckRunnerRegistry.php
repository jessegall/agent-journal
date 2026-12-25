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
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Enums\CheckStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\CacheManager;

/**
 * Finds the installed runner that owns a check's target.
 */
final readonly class CheckRunnerRegistry
{
    public function __construct(private Journal $journal, private CacheManager $cache) {}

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
        $target = $check->targetReference();
        $runner = $this->for($target)->getOrThrow(new AuthorizationException());
        $key = 'automation-check:'.hash('sha256', $target->toText()."\0".$check->command);
        $work = static fn (): CheckResultData => $runner->run($actor, $target, $check->command);
        $result = $this->cache->lock($key, BoundedCheck::LOCK_SECONDS_LIMIT)->get($work);

        if ($result instanceof CheckResultData) {
            return $result;
        }

        return CheckResultData::from(['status' => CheckStatus::Waiting]);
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
