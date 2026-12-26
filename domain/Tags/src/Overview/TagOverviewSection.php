<?php

declare(strict_types=1);

namespace Domain\Tags\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Tags\Models\Tag;
use Override;

/**
 * The tags an agent finds the most records with, in one line of its overview.
 */
final readonly class TagOverviewSection implements OverviewSection
{
    /**
     * The most tags the line names, as every session of an agent pays for it.
     */
    private const int NAMED_LIMIT = 10;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heading(): string
    {
        return __('tags.overview.heading');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function priority(): int
    {
        return 300;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function linesFor(Actor $actor): array
    {
        $tags = Tag::query()->mostUsedFirst($actor)->limit(self::NAMED_LIMIT)->get();

        if ($tags->isEmpty()) {
            return [];
        }

        $names = $tags->map(static fn (Tag $tag): string => "{$tag->name} {$tag->tagged_records_count}")->implode(', ');

        return [__('tags.overview.line', ['tags' => $names])];
    }
}
