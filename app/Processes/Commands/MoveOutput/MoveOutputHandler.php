<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutput;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\AttachOutputWork\AttachOutputWorkCommand;
use App\Processes\Exceptions\MoveRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use Carbon\CarbonImmutable;
use Generator;

/**
 * Under the run's lock: a run already numbered answers its number again, a run that ended first answers none, and
 * a timed run that ran longer than the wait it was admitted with gets the next number and its work state.
 */
#[AtomicChildren('A moved output has its work state.')]
final readonly class MoveOutputHandler implements CommandHandler
{
    /**
     * @return Generator<int, AttachOutputWorkCommand, null, int|null>
     *
     * @throws MoveRefused
     */
    public function handle(MoveOutputCommand $command): Generator
    {
        $run = ProcessRun::query()->acrossActors()->whereKey($command->runId)->lockForUpdate()->sole();

        if (! $run->isByActor($command->dispatchedBy())) {
            throw MoveRefused::ofAnotherActor($run->id);
        }

        $numbered = ProcessOutput::findOfRun($run->id);

        if ($numbered !== null && $numbered->hasMovedOn()) {
            return $numbered->number;
        }

        if ($run->lifecycle->isFinal()) {
            return null;
        }

        if (! $run->isTimed()) {
            throw MoveRefused::foreground($run->id);
        }

        if ($run->started_at === null
            || $run->started_at->addSeconds($run->foreground_seconds)->isAfter(CarbonImmutable::now())) {
            throw MoveRefused::beforeDeadline($run->id, $run->foreground_seconds);
        }

        $output = $numbered ?? ProcessOutput::create($run);
        $output->moveOn($run->foreground_seconds);

        yield new AttachOutputWorkCommand($run->id, $output->number);

        return $output->number;
    }
}
