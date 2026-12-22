<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Toolkits\Models\ToolkitImage;

/**
 * Which of the images to read.
 *
 * @extends ResourceFilters<ToolkitImage>
 */
final readonly class ImageFilters extends ResourceFilters
{
    /**
     * Every image, by name.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->orderedByName());
    }
}
