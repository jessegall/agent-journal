<?php

declare(strict_types=1);

namespace App\Deprecated\Projects;

use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Exceptions\ProjectNotSelected;
use PhpOption\None;
use PhpOption\Option;

/**
 * The destination of a create from the sender's choice, else from the current selection; the bus checks it after.
 *
 * @deprecated
 */
final readonly class ProjectDestination implements ProjectDestinationContract
{
    public function __construct(private CurrentProject $projects) {}

    public function projectFor(Option $selected): string
    {
        $selection = $this->projects->selection();

        if ($selection->isForUnassignedAgent()) {
            throw ProjectNotSelected::forAgentWithoutProject();
        }

        return $selected->getOrCall($selection->projectId(...));
    }

    public function selectedProject(): string
    {
        return $this->projectFor(None::create());
    }

    public function ownerFor(Option $selected): ProjectOwner
    {
        if ($selected->isDefined()) {
            return ProjectOwner::fromKey($selected->get());
        }

        $selection = $this->projects->selection();

        if ($selection->isForUnassignedAgent()) {
            return ProjectOwner::global();
        }

        return ProjectOwner::forProject($selection->projectId());
    }
}
