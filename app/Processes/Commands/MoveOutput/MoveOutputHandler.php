<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutput;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MoveOutputOn\MoveOutputOnCommand;
use App\Processes\Exceptions\MoveRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Under the run's lock: a run already numbered answers its number again, a run that ended first answers none, and
 * a timed run that ran longer than the wait it was admitted with gets the next number and its work state.
 */
// ----------[ Attributes ]----------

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
