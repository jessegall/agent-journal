<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Dto\ProcessOrigin;
use Domain\Integrations\Dto\ContainerCaller;
use SensitiveParameter;

/**
 * Finds the agent a request from a container comes from, by the token the container holds.
 */
final readonly class ContainerCallerReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ShellSegmentReader $segments,
        private ProcessReader $processes,
    ) {}

    /**
     * The agent with the token: that of its open run, or that of the running background process with the name.
     *
     * @param  string  $name
     * @param  string  $token
     * @return Option<ContainerCaller>
     */
    public function callerWith(string $name, #[SensitiveParameter] string $token): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byToken($token)->open())
            ->map(self::callerOfRun(...))
            ->orElse($this->segments->actorWithProcessToken($name, $token)->map($this->callerOfProcess($name, ?)));
    }

    /**
     * The agent of the run, with everything its turn counts for.
     */
    private static function callerOfRun(DriverRunContract $run): ContainerCaller
    {
        return new ContainerCaller($run->actorId, $run->subjects());
    }

    /**
     * The agent of the process, with everything the turn counted for that started it.
     */
    private function callerOfProcess(string $processId, string $actorId): ContainerCaller
    {
        $subjects = $this->processes->originOf($processId)
            ->map(static fn (ProcessOrigin $found): array => $found->subjects())
            ->getOrElse([]);

        return new ContainerCaller($actorId, $subjects);
    }
}
