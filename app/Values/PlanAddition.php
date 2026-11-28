<?php

declare(strict_types=1);

namespace App\Values;

use App\Agents\Values\PlanFile;
use App\Agents\Values\PlanStateFile;
use App\Exceptions\PlanAdditionClash;
use App\Hosts\Protocol\Payloads\HostRestartFilePayload;

/**
 * What start plan parts add to a start: files, side sockets and at most one restart file.
 */
final readonly class PlanAddition
{
    /**
     * @param  list<PlanFile>  $files
     * @param  list<string>  $sideSockets
     * @param  list<string>  $keptFiles  files a device keeps for its binding between two sessions, such as a sign-in
     * @param  list<PlanStateFile>  $stateFiles  fields merged into a driver's state file before it runs
     */
    public function __construct(
        public array $files = [],
        public array $sideSockets = [],
        public HostRestartFilePayload|null $restartWhenFile = null,
        public array $keptFiles = [],
        public array $stateFiles = [],
    ) {}

    /**
     * This addition followed by the other.
     *
     * @throws PlanAdditionClash
     */
    public function with(self $other): self
    {
        if ($this->restartWhenFile !== null && $other->restartWhenFile !== null) {
            throw PlanAdditionClash::of('restart file');
        }

        return new self(
            [...$this->files, ...$other->files],
            [...$this->sideSockets, ...$other->sideSockets],
            $this->restartWhenFile ?? $other->restartWhenFile,
            [...$this->keptFiles, ...$other->keptFiles],
            [...$this->stateFiles, ...$other->stateFiles],
        );
    }
}
