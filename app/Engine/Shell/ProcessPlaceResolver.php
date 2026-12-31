<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Contracts\ProcessPlaceSource;
use App\Engine\Shell\Dto\ProcessLocation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds what gives processes another place to run than beside their agent.
 */
#[Scoped]
final readonly class ProcessPlaceResolver
{
    public function __construct(private Journal $journal) {}

    /**
     * The source that places a named process; none while no domain gives places.
     *
     * @return Option<ProcessPlaceSource>
     */
    public function first(): Option
    {
        foreach ($this->sources() as $source) {
            return new Some($source);
        }

        return new None();
    }

    /**
     * The source of the key; none while its domain is off.
     *
     * @return Option<ProcessPlaceSource>
     */
    public function find(string $key): Option
    {
        foreach ($this->sources() as $source) {
            if ($source->key() === $key) {
                return new Some($source);
            }
        }

        return new None();
    }

    /**
     * Whether the process runs on a machine of a place that cannot be heard now.
     */
    public function isAway(ProcessLocation $location): bool
    {
        return $location->place
            ->flatMap($this->find(...))
            ->filter(static fn (ProcessPlaceSource $source): bool => $source->isAway($location->processId))
            ->isDefined();
    }

    /**
     * What runs the processes of the key, or a launcher that reaches nothing while no source has it.
     */
    public function launcherOf(string $key): ProcessLauncher
    {
        return $this->find($key)
            ->map(static fn (ProcessPlaceSource $source): ProcessLauncher => $source->launcher())
            ->getOrCall(static fn (): ProcessLauncher => new AbsentProcessLauncher());
    }

    /**
     * @return iterable<int, ProcessPlaceSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(ProcessPlaceSource::class)->make();
    }
}
