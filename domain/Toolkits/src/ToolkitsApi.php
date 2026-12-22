<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;

/**
 * The finds of the images for other domains.
 */
final readonly class ToolkitsApi implements Contracts\ToolkitsApi, DomainApi
{
    /**
     * @use AccessesResources<ToolkitImage, ToolkitImageResource, ImageFilters>
     */
    use AccessesResources;

    /**
     * Every image.
     *
     * @return ModelQuery<ToolkitImage>
     */
    private function records(): ModelQuery
    {
        return ToolkitImage::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): ImageFilters
    {
        return ImageFilters::all();
    }
}
