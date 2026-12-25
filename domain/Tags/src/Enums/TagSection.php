<?php

declare(strict_types=1);

namespace Domain\Tags\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The parts of the list of tags: those with several records, and those with one, which are often a second spelling.
 */
enum TagSection: string
{
    use ComparesSelf;

    case Used = 'used';
    case Once = 'once';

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
