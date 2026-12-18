<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Http\Data\LocalProjectStartData;
use App\Http\Data\ProjectChoiceData;
use App\Http\Data\ProjectPlaceData;
use Illuminate\Contracts\Session\Session;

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
     * The item that starts a chat for a folder on the user's machine that is no project yet, with the command of the
     * project the session made for it.
     */
    public function localStart(Session $session): LocalProjectStartData;

    /**
     * The event groups that change the choices, such as a project linked or an agent that started in one.
     *
     * @return list<class-string>
     */
    public function invalidatedBy(): array;

    /**
     * Whether the actor can choose the project, checked for the one project alone.
     */
    public function offers(Actor $actor, string $projectId): bool;

    /**
     * The project the agent of the actor works in now; none while it works in none.
     *
     * @param  string  $actorId
     * @return Option<ProjectPlaceData>
     */
    public function placeOf(string $actorId): Option;
}
