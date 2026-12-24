<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use SensitiveParameter;

/**
 * Finds the agent a request from a container comes from, by the token the container holds.
 */
final readonly class ContainerCallerReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ShellSegmentReader $segments,
    ) {}

    /**
     * The id of the agent: the token is that of its open run, or that of the running background process with the name.
     *
     * @param  string  $name
     * @param  string  $token
     * @return Option<string>
     */
    public function actorWith(string $name, #[SensitiveParameter] string $token): Option
    {
        return $this->runs->openRunWithToken($token)
            ->map(static fn (DriverRun $run): string => $run->actor_id)
            ->orElse($this->segments->actorWithProcessToken($name, $token));
    }
}
