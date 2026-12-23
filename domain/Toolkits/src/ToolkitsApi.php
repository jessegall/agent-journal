<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Override;

/**
 * The finds of the images for other domains, and the choice of one for an agent.
 */
final readonly class ToolkitsApi implements Contracts\ToolkitsApi, DomainApi
{
    /**
     * @use AccessesResources<ToolkitImage, ToolkitImageResource, ImageFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chooseImageFor(string $agentActorId, string $imageId): void
    {
        $this->commands->dispatch(new ChooseAgentImageCommand($imageId, $agentActorId));
    }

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
