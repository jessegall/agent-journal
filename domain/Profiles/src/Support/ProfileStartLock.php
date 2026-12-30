<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentStartLock;
use Override;

/**
 * Keeps an agent from starting agents when its profile forbids it.
 */
final readonly class ProfileStartLock implements AgentStartLock
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reasonFor(AgentContract $agent): Option
    {
        return $this->access->accessOf($agent->actorId)->dispatchRefusal()
            ->map(static fn (): string => __('profiles.start_lock'));
    }
}
