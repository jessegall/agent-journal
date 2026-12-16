<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\CreationOptionData;

/**
 * The projects an actor can choose from, such as one for a new agent to work in.
 */
interface ProjectChoiceSource
{
    /**
     * The projects the actor can choose, each as an option.
     *
     * @param  Actor  $actor
     * @return list<CreationOptionData>
     */
    public function choicesFor(Actor $actor): array;

    /**
     * The projects shown in the list that the actor cannot choose, each as a disabled option that says why.
     *
     * @param  Actor  $actor
     * @return list<CreationOptionData>
     */
    public function unusableFor(Actor $actor): array;

    /**
     * The option that opens the way to connect a project, offered while there is none to choose.
     */
    public function connectOption(): CreationOptionData;

    /**
     * The ids of the projects whose own folder an agent writes in now, so a new agent there gets a separate copy.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function busyFor(Actor $actor): array;

    /**
     * Whether the actor can choose the project, checked for the one project alone.
     */
    public function offers(Actor $actor, string $projectId): bool;
}
