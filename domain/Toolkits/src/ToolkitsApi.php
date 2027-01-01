<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Toolkits\Commands\AddAgentProgram\AddAgentProgramCommand;
use Domain\Toolkits\Commands\ChooseAgentImage\ChooseAgentImageCommand;
use Domain\Toolkits\Models\ToolkitImage;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The finds of the images for other domains, and the choice of one for an agent.
 */
#[Scoped]
final readonly class ToolkitsApi implements Contracts\ToolkitsApi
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
     * {@inheritDoc}
     */
    #[Override]
    public function addProgramFor(string $agentActorId, string $program, string $allowedByActorId): void
    {
        $this->commands->dispatch(new AddAgentProgramCommand($agentActorId, $program, $allowedByActorId));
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
