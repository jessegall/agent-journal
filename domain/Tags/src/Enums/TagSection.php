<?php

declare(strict_types=1);

namespace Domain\Tags\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Tags\Models\Tag;

/**
 * The parts of the list of tags: those with several records, and those with one, which are often a second spelling.
 */
enum TagSection: string
{
    use ComparesSelf;

    case Used = 'used';
    case Once = 'once';

    /**
     * The part a tag of a query that counts its records stands in.
     */
    public static function of(Tag $tag): self
    {
        return $tag->tagged_records_count === 1 ? self::Once : self::Used;
    }

    /**
     * The name of the part.
     */
    public function label(): string
    {
        return match ($this) {
            self::Used => __('tags.title'),
            self::Once => __('tags.filter.once'),
        };
    }
}
