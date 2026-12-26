<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Chat\Data\NewChatStartSectionData;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Chat\Data\ProjectLocationData;
use Illuminate\Http\Request;

/**
 * The projects an actor can choose from, such as one for a new agent to work in; its #[ReloadSignal] names the event
 * groups that change the choices.
 */
interface ProjectChoiceSource
{
    /**
     * The projects the actor can choose, with their folders and ways to connect one.
     *
     * @param  Actor  $actor
     * @return list<ProjectChoiceData>
     */
    public function choicesFor(Actor $actor): array;

    /**
     * The source's controls for starting a chat.
     */
    public function startSection(Request $request): NewChatStartSectionData;

    /**
     * The event groups that change those controls; none while nobody uses them.
     *
     * @param  Request  $request
     * @return list<class-string>
     */
    public function startSignals(Request $request): array;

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
