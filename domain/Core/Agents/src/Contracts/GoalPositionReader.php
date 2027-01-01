<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\GoalPosition;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * What comes before a goal its agent holds, as far as the acting actor may see it.
 */
#[Scoped]
#[Bind(Support\GoalPositionReader::class)]
interface GoalPositionReader
{
    /**
     * Where the goal stands; none when its agent holds it no more, it waits or the actor may not see it.
     *
     * @param  GoalItem  $goal
     * @return Option<GoalPosition>
     */
    public function read(GoalItem $goal): Option;

    /**
     * Where each of at most 100 goals stands, by its record as text; one without a position is left out.
     *
     * @param  list<GoalItem>  $goals
     * @return array<string, GoalPosition>
     */
    public function readMany(array $goals): array;
}
