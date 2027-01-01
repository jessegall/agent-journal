<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectLink;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;

#[Handles(CreateProjectLinkCommand::class)]
final readonly class CreateProjectLinkHandler extends CommandHandler
{
    public function __construct(private ActorUserReader $users, private ActorResolver $actors) {}

    /**
     * Gives the project a link waiting on a new code of the user who asks.
     */
    public function handle(Actor $actor, Project $project): Project
    {
        $user = $this->actors->actorOf($this->users->userOf($actor));

        $project->issueLinkCode($user);

        return $project;
    }
}
