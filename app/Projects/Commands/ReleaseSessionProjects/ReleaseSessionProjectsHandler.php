<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReleaseSessionProjects;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Models\SessionProject;
use App\Sessions\Models\SessionTurn;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SessionScope;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(SessionRecord::class, new SessionScope())]

// ----------[ Class ]----------

/**
 * Takes each project's state off a session that took its projects.
 */
final readonly class ReleaseSessionProjectsHandler implements CommandHandler
{
    /**
     * @param  SessionProjectResolver<Collection<int, SessionProject>>  $projects
     * @param  SessionTurnResolver<Collection<int, SessionTurn>>  $turns
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private SessionProjectResolver $projects,

        #[Resolve(Resolve::COLLECTION)]
        private SessionTurnResolver $turns,

    ) {}

    public function handle(ReleaseSessionProjectsCommand $command): void
    {
        // A session that never had a turn admitted never took its projects.
        if (! $this->turns->exists()) {
            return;
        }

        foreach ($this->projects->resolve() as $record) {
            $record->release();
        }
    }
}
