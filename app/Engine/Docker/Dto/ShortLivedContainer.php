<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;

/**
 * A container that runs once and is removed: its start, the most seconds it gets, the Dockerfile its image is built from
 * and what follows it while it runs.
 */
final class ShortLivedContainer extends JournalDto
{
    /**
     * @param  ContainerStart  $start
     * @param  int  $secondsLimit
     * @param  Option<string>  $dockerfile  a path from the project's root; none for an image Docker already holds
     * @param  Option<Closure(string): bool>  $goesOn  none when nothing follows it
     */
    public function __construct(
        public readonly ContainerStart $start,
        public readonly int $secondsLimit,
        public readonly Option $dockerfile = new None(),
        public readonly Option $goesOn = new None(),
    ) {}

    /**
     * The same container, started as given.
     */
    public function startedAs(ContainerStart $start): self
    {
        return clone ($this, ['start' => $start]);
    }

    /**
     * The same container, its image built from the Dockerfile first when that changed.
     */
    public function builtFrom(string $dockerfile): self
    {
        return clone ($this, ['dockerfile' => new Some($dockerfile)]);
    }

    /**
     * The same container, followed while it runs: every few seconds the closure gets what it printed as errors so far, and
     * says whether it goes on. One that does not is stopped, and has no exit code.
     *
     * @param  Closure(string): bool  $goesOn
     * @return self
     */
    public function followedBy(Closure $goesOn): self
    {
        return clone ($this, ['goesOn' => new Some($goesOn)]);
    }
}
