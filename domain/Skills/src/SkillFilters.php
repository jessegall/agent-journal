<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Skills\Models\Skill;
use Override;

/**
 * Which of the skills to read.
 *
 * @extends ResourceFilters<Skill>
 */
final readonly class SkillFilters extends ResourceFilters
{
    /**
     * The oldest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldestNumberFirst());
    }

    /**
     * The skill the journal ships under the key.
     */
    public static function shipped(string $key): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->shippedAs($key));
    }
}
