<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Exceptions\MoveRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, new ActorScope('actor'))]

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

/**
 * Under the run's lock: a run already numbered answers its number again, a run that ended first answers none, and
 * a timed run that ran longer than the wait it was admitted with gets the next number and its work state.
 */
final readonly class MoveOutputHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Option<int>
     *
     * @throws MoveRefused
     */
    public function handle(MoveOutputCommand $command): Option
    {
        $run = $this->run->resolve();

        $numbered = $this->numberedOutput($run);
        $movedOn = $numbered->filter(static fn (ProcessOutput $output) => $output->hasMovedOn());

        if ($movedOn->isDefined()) {
            return $movedOn->map(static fn (ProcessOutput $output): int => $output->number);
        }

        if ($run->lifecycle->isFinal()) {
            return None::create();
        }

        return $this->moveOutput($run, $numbered);
    }

    /**
     * @param  Option<ProcessOutput>  $numbered
     * @return Option<int>
     */
    private function moveOutput(ProcessRun $run, Option $numbered): Option
    {
        $this->assertWaitElapsed($run);
        $output = $numbered->getOrCall(static fn () => $run->createProcessOutput());
        $output->moveOn($run->foreground_seconds);

        return Some::create($output->number);
    }

    private function assertWaitElapsed(ProcessRun $run): void
    {
        $runId = $run->id;

        if (! $run->isTimed()) {
            throw MoveRefused::foreground($runId);
        }

        $foregroundSeconds = $run->foreground_seconds;
        $startedAt = $run->started_at;

        if ($this->cannotExtendForeground($startedAt, $foregroundSeconds)) {
            throw MoveRefused::beforeDeadline($runId, $foregroundSeconds);
        }
    }

    /** @return Option<ProcessOutput> */
    private function numberedOutput(ProcessRun $run): Option
    {
        $output = $run->processOutputs->first();

        return Option::fromValue($output);
    }

    /** @phpstan-assert-if-false !=null $startedAt */
    private function cannotExtendForeground(\Carbon\CarbonImmutable|null $startedAt, int $foregroundSeconds): bool
    {
        return $startedAt === null
            || $startedAt->addSeconds($foregroundSeconds)->isAfter(CarbonImmutable::now());
    }
}
