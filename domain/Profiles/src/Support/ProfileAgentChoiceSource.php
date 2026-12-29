<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentChoiceSource;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * The choices of the profile an agent works by.
 */
final readonly class ProfileAgentChoiceSource implements AgentChoiceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choiceOf(string $actorId): Option
    {
        return Profile::query()->forAgent($actorId)->option()
            ->map(static fn (Profile $profile) => $profile->asResource()->agentChoice());
    }
}
