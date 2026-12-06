<?php

declare(strict_types=1);

namespace App\Projects\Commands\AdmitSessionProjects;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SessionScope;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionRecord::class, new SessionScope())]

// ----------[ Class ]----------

/**
 * Puts each of the session's projects on its stack, with the folder the project has in the container.
 */
final readonly class AdmitSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  SessionProjectResolver<Collection<int, SessionProject>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private SessionProjectResolver $projects,

    ) {}

    public function handle(AdmitSessionProjectsCommand $command): void
    {
        foreach ($this->projects->resolve() as $record) {
            $record->admit(ProjectResolver::one($record->project_id)->resolve()->container_folder);
        }
    }
}
