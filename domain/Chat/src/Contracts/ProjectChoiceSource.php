<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\LocalProjectStartData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Illuminate\Contracts\Session\Session;

/**
 * The projects an actor can choose from, such as one for a new agent to work in; its #[ReloadSignal] names the event
 * groups that change the choices.
 */
interface ProjectChoiceSource
{
    /**
     * The projects the actor can choose, each with its source and the folders it offers, those with Git first, and the ways to connect one last.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function choicesFor(Actor $actor): array;

    /**
     * The item that starts the work in a folder on the user's machine that is no project yet, with the command of the
     * project the session made for it.
     */
    public function localStart(Session $session): LocalProjectStartData;

    /**
     * Whether the actor can choose the project and the folder of it, checked for the one project alone.
     *
     * @param  string  $project  the project by the value of its choice
     * @param  Option<string>  $folder  the folder by its value; none for the project's usual one
     * @return bool
     */
    public function offers(string $project, Option $folder = new None()): bool;

    /**
     * The project the agent of the actor works in now; none while it works in none.
     *
     * @param  string  $actorId
     * @return Option<ProjectLocationData>
     */
    public function locationOf(string $actorId): Option;
}
