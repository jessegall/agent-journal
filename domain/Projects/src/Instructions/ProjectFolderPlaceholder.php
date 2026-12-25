<?php

declare(strict_types=1);

namespace Domain\Projects\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use Override;

/**
 * The folder the agent finds its project in.
 */
#[PlaceholderKey('project.folder')]
final readonly class ProjectFolderPlaceholder implements InstructionPlaceholder
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('projects.instructions.project_folder');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $run = $this->runs->findFirst(DriverRunFilters::byActors($actor->actorId())->open()->withMachineRun());
        $machineFolder = $run->filterNot(self::worksInAgentContainer(...))->flatMap(self::workingFolderOf(...));
        $checkout = ProjectCheckout::query()->activeOf($actor->actorId())->option();
        $containerFolder = $checkout->map(static fn (): string => ProjectFolderSource::FOLDER);

        return $machineFolder->orElse($containerFolder);
    }

    /**
     * Whether the run's agent works in its container, where the project lies at the container's own folder.
     */
    private static function worksInAgentContainer(DriverRunContract $run): bool
    {
        return $run->worksInAgentContainer();
    }

    /**
     * The folder the run works in on the user's machine; none when it names none.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    private static function workingFolderOf(DriverRunContract $run): Option
    {
        return $run->workingFolder;
    }
}
