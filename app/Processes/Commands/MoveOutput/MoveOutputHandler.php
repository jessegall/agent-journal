<?php

declare(strict_types=1);

namespace App\Processes\Commands\MoveOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Exceptions\MoveRefused;
use App\Processes\Models\ProcessOutput;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessOutputResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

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

        #[Resolver]
        private ProcessOutputResolver $output,

    ) {}

    /**
     * @return Option<int>
     *
     * @throws MoveRefused
     */
    public function handle(MoveOutputCommand $command): Option
    {
        $run = $this->run->resolve();

        if (! $run->isByActor($command->actor())) {
            throw MoveRefused::ofAnotherActor($run->id);
        }

        $numbered = $this->output->forRun($run->id)->optional()->resolve();
        $movedOn = $numbered->filter(static fn (ProcessOutput $output) => $output->hasMovedOn());

        if ($movedOn->isDefined()) {
            return Some::create($movedOn->get()->number);
        }

        if ($run->lifecycle->isFinal()) {
            return None::create();
        }

        $this->assertWaitElapsed($run);

        return Some::create($this->moveNumberedOutput($run, $numbered));
    }

    /**
     * @param  Option<ProcessOutput>  $numbered
     */
    private function moveNumberedOutput(ProcessRun $run, Option $numbered): int
    {
        $output = $numbered->getOrCall(static fn () => $run->createProcessOutput());
        $output->moveOn($run->foreground_seconds);

        return $output->number;
    }

    private function assertWaitElapsed(ProcessRun $run): void
    {
        if (! $run->isTimed()) {
            throw MoveRefused::foreground($run->id);
        }

        if ($run->started_at === null
            || $run->started_at->addSeconds($run->foreground_seconds)->isAfter(CarbonImmutable::now())) {
            throw MoveRefused::beforeDeadline($run->id, $run->foreground_seconds);
        }
    }
}
