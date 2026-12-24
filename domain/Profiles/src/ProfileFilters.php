<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Profiles\Models\Profile;
use Override;

/**
 * Which of the profiles users can choose to read.
 *
 * @extends ResourceFilters<Profile>
 */
final readonly class ProfileFilters extends ResourceFilters
{
    /**
     * The one for the main agent first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->mainAgentFirst());
    }

    /**
     * The profile the agent works by.
     */
    public static function forAgent(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forAgent($actorId));
    }
}
