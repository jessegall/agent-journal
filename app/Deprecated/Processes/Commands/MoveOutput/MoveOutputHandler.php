<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MoveOutput;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MoveOutputOn\MoveOutputOnCommand;
use App\Deprecated\Processes\Exceptions\MoveRefused;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Processes\Commands\MoveOutput\MoveOutputCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Under the run's lock: a run already numbered answers its number again, a run that ended first answers none, and
 * a timed run that ran longer than the wait it was admitted with gets the next number and its work state.
 */
final readonly class MoveOutputHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProcessRunResolver $run,

    ) {}

    /**
     * @return Generator<int, MoveOutputOnCommand, mixed, Option<int>>
     *
     * @throws MoveRefused
     */
    public function handle(MoveOutputCommand $command): Generator
    {
        $run = $this->run->ownedBy($command->actor())->acrossActors()->acrossProjects()->byId($command->runId)->resolve();

        $numbered = $this->numberedOutput($run);
        $movedOn = $numbered->filter(static fn (ProcessOutput $output) => $output->hasMovedOn());

        if ($movedOn->isDefined()) {
            return $movedOn->map(static fn (ProcessOutput $output): int => $output->number);
        }

        if ($run->lifecycle->isFinal()) {
            return None::create();
        }

        $this->assertWaitElapsed($run);

        $number = yield from $this->childResult(new MoveOutputOnCommand($run->id, $run->foreground_seconds));

        return Some::create($number);
    }

    private function assertWaitElapsed(ProcessRun $run): void
    {
        $runId = $run->id;

        if (! $run->isTimed()) {
            throw MoveRefused::foreground($runId);
        }

        $foregroundSeconds = $run->foreground_seconds;
        $startedAt = $run->started_at;

        if ($this->hasRemainingForegroundTime($startedAt, $foregroundSeconds)) {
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
    private function hasRemainingForegroundTime(CarbonImmutable|null $startedAt, int $seconds): bool
    {
        return $startedAt === null
            || $startedAt->addSeconds($seconds)->isAfter(CarbonImmutable::now());
    }
}
