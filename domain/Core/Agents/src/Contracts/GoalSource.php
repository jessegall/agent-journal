<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalOffer;

/**
 * A kind of work the journal gives an agent as its next goal. Which project's work an agent takes and what it may read
 * stay with the source, as only the source knows them.
 */
interface GoalSource
{
    /**
     * The best work of this kind the agent can take now; none when there is none for it.
     *
     * @param  string  $actorId
     * @return Option<GoalOffer>
     */
    public function bestFor(string $actorId): Option;

    /**
     * Gives the agent the offered work; no when it can no longer take it.
     */
    public function grant(GoalOffer $offer): bool;

    /**
     * Those of the actors that work on something of this kind now.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function activeAmong(array $actorIds): array;
}
