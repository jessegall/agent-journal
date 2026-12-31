<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Which tasks to read.
 *
 * @extends ResourceFilters<Task>
 */
final readonly class TaskFilters extends ResourceFilters
{
    /**
     * The lowest number first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->lowestNumberFirst());
    }

    /**
     * The tasks the actor has.
     */
    public static function heldBy(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->heldBy($actorId));
    }

    /**
     * Keeps the tasks that have not ended.
     */
    public function notEnded(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->notEnded());
    }

    /**
     * Gives each task with what it waits for.
     */
    public function withWaits(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withWaitRecords());
    }

    /**
     * Keeps the tasks that need a user, the user of the id among them when one is given.
     *
     * @param  Option<string>  $userId
     * @return self
     */
    public function needingUser(Option $userId = new None()): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->needingUser($userId));
    }

    /**
     * Keeps the tasks whose title holds the words, and the one whose number they name; all of them without words.
     *
     * @param  Option<string>  $words
     * @return self
     */
    public function titleHolding(Option $words = new None()): self
    {
        foreach ($words as $typed) {
            return $this->where(static fn (ModelQuery $query): ModelQuery => $query->holdingWordsIn(['title'], $typed));
        }

        return $this;
    }
}
