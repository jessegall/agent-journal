<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Questions\Models\Question;
use Override;

/**
 * Which questions to read.
 *
 * @extends ResourceFilters<Question>
 */
final readonly class QuestionFilters extends ResourceFilters
{
    /**
     * The newest question first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestNumberFirst());
    }

    /**
     * Keeps the questions the actors asked.
     *
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function askedBy(array $actorIds): self
    {
        return self::all()->where(static fn (ModelQuery $query): ModelQuery => $query->forActorIds($actorIds));
    }

    /**
     * Keeps the questions that have their answer.
     */
    public function answered(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->answered());
    }
}
