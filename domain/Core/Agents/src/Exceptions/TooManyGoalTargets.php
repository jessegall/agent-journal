<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when the positions of more goals are asked for than one read takes.
 */
final class TooManyGoalTargets extends DomainRefusal
{
    /**
     * The refusal, with the most that one read takes.
     */
    public static function above(int $limit): self
    {
        return new self('agents.goals.too_many', __('agents.goal_targets.limit', ['count' => $limit]));
    }
}
