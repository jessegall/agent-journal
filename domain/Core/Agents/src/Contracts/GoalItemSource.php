<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\GoalItem;

/**
 * The goals of one kind that agents have, read from their records.
 */
interface GoalItemSource
{
    /**
     * The goals of this kind the actors have, in the order they are taken.
     *
     * @param  list<string>  $actorIds
     * @return list<GoalItem>
     */
    public function items(array $actorIds): array;
}
