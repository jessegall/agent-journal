<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use Domain\Core\Agents\Contracts\GoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use LogicException;

/**
 * Reported when a source offers a goal for another agent, under another source or outside the priority scale.
 */
final class RefusedGoalOffer extends LogicException
{
    /**
     * The offer the source may not make.
     *
     * @param  GoalSource  $source
     * @param  GoalOffer  $offer
     * @return self
     */
    public static function of(GoalSource $source, GoalOffer $offer): self
    {
        $made = "for agent {$offer->actorId}, as {$offer->source}, at priority {$offer->priority}";

        return new self('The goal source '.$source::class." offered a goal it may not: {$made}.");
    }
}
