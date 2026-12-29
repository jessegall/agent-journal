<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopy;
use App\Engine\Drivers\CleanUp\Contracts\AgentCopySource;
use App\Engine\Drivers\CleanUp\Contracts\AwaitsLook;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Has the driver of an agent clean up after it, with the copy of the project that agent works in. An agent whose driver
 * never ran leaves only that copy.
 */
#[Scoped]
final readonly class AgentCleaner
{
    public function __construct(private DriverRegistry $drivers, private Journal $journal) {}

    /**
     * Whether the driver can clean up after the agent, when these loose files may be lost.
     *
     * @param  string  $actorId
     * @param  list<string>  $lostFiles
     * @return CleanUpStatus
     */
    public function statusFor(string $actorId, array $lostFiles = []): CleanUpStatus
    {
        $copy = $this->copyOf($actorId);

        return $this->driverOf($actorId)
            ->map(static fn (Driver $driver): CleanUpStatus => $driver->canCleanUp($actorId, $copy, $lostFiles))
            ->getOrCall(static fn (): CleanUpStatus => new CleanUpStatus($copy->blockers($lostFiles)));
    }

    /**
     * Has the driver clean up after the agent.
     *
     * @param  string  $actorId
     * @param  list<string>  $lostFiles
     *
     * @throws CleanUpRefused while something keeps the agent
     */
    public function cleanUp(string $actorId, array $lostFiles = []): void
    {
        $copy = $this->copyOf($actorId);

        foreach ($this->driverOf($actorId) as $driver) {
            $driver->cleanUp($actorId, $copy, $lostFiles);

            return;
        }

        new CleanUpStatus($copy->blockers($lostFiles))->assertFree();

        $copy->remove($lostFiles);
    }

    /**
     * Has the driver clean up after the agent whatever is lost.
     */
    public function forceCleanUp(string $actorId): void
    {
        $copy = $this->copyOf($actorId);

        foreach ($this->driverOf($actorId) as $driver) {
            $driver->forceCleanUp($actorId, $copy);

            return;
        }

        $copy->removeByForce();
    }

    /**
     * The copy of the agent that is looked at on request; none for a copy the journal reads itself.
     *
     * @param  string  $actorId
     * @return Option<AwaitsLook>
     */
    public function awaitedCopyOf(string $actorId): Option
    {
        $copy = $this->copyOf($actorId);

        if (! $copy instanceof AwaitsLook) {
            return new None();
        }

        return new Some($copy);
    }

    /**
     * The driver of the agent's newest run; none for an agent that never ran.
     *
     * @param  string  $actorId
     * @return Option<Driver>
     */
    private function driverOf(string $actorId): Option
    {
        return DriverRun::query()->newestOfActors([$actorId])->option()
            ->map(fn (DriverRun $run): Driver => $this->drivers->driverFor($run->driver));
    }

    /**
     * The copy of a project the agent works in, as the domain that made it describes it.
     */
    private function copyOf(string $actorId): AgentCopy
    {
        $sources = $this->journal->extensions()->implementing(AgentCopySource::class)->make();

        foreach ($sources as $source) {
            foreach ($source->copyOf($actorId) as $copy) {
                return $copy;
            }
        }

        return new NoCopy();
    }
}
