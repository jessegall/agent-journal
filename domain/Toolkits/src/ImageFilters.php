<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Toolkits\Models\ToolkitImage;
use Override;

/**
 * Which of the images to read.
 *
 * @extends ResourceFilters<ToolkitImage>
 */
final readonly class ImageFilters extends ResourceFilters
{
    /**
     * By name.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->orderedByName());
    }

    /**
     * The images with a good build, which an agent can start on.
     */
    public static function live(): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->live());
    }
}
