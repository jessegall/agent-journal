<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Toolkits\Commands\ProposeImageTool\ProposeImageToolCommand;
use Domain\Toolkits\Data\ProposeImageToolData;
use Domain\Toolkits\Models\ToolkitImageProposal;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Spatie\LaravelData\Optional;

/**
 * Has an agent propose a tool of Dockerfile lines for an image, as the tool of agents does.
 */
trait ProposesImageTools
{
    use SeedsAccounts;
    use SeedsToolkitImages;

    private const string LINES = 'RUN apt-get update && apt-get install -y rsync';

    /**
     * The proposal of the agent for the image.
     */
    protected function propose(
        Actor $agent,
        ToolkitImageResource $image,
        string $lines = self::LINES,
        string $name = 'rsync',
        string|Optional $toolkit = new Optional(),
    ): ToolkitImageProposal {
        $data = ProposeImageToolData::new($name, $lines, 'rsync --version', 'The tests copy files.', $toolkit);
        $command = new ProposeImageToolCommand($image->id, $data);
        $proposed = $this->asActor($agent, fn () => $this->dispatch($command));

        return ToolkitImageProposal::query()->findOrFail($proposed->id);
    }
}
