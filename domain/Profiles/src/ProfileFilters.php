<?php

declare(strict_types=1);

namespace Domain\Profiles;

use App\Engine\Domains\ArgumentReader;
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
     * The name of the limit to the profiles users can choose.
     */
    public const string OFFERED = 'offered';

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

    /**
     * The profiles these agents work by, also one the journal keeps for itself.
     *
     * @param  string|list<string>  ...$actorIds
     * @return self
     */
    public static function holdingAgents(string|array ...$actorIds): self
    {
        $ids = ArgumentReader::itemsOf($actorIds);

        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->withoutGlobalScope(self::OFFERED)->forAgents($ids),
        );
    }
}
