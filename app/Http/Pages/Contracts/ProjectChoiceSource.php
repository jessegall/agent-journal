<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\ProjectChoiceData;

/**
 * The projects an actor can choose from, such as one for a new agent to work in.
 */
interface ProjectChoiceSource
{
    /**
     * The projects the actor can choose, each with its source and the workspaces it offers, those with Git first.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function choicesFor(Actor $actor): array;

    /**
     * The projects shown in the list that the actor cannot choose, each as a disabled option that says why.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function unusableFor(Actor $actor): array;

    /**
     * The option that opens the way to connect a project, offered while there is none to choose.
     */
    public function connectOption(): ProjectChoiceData;

    /**
     * Whether the actor can choose the project, checked for the one project alone.
     */
    public function offers(Actor $actor, string $projectId): bool;
}
