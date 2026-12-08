<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\CreateProject\CreateProjectCommand;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Creates the local project once; running it again for the same key changes nothing.
 */
#[Atomic]
final readonly class ProvisionLocalProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProjectResolver::WITH_KEY)]
        private ProjectResolver $projects,

    ) {}

    /**
     * @return Generator<int, CreateProjectCommand, mixed, void>
     */
    public function handle(ProvisionLocalProjectCommand $command): Generator
    {
        if ($this->projects->exists()) {
            return;
        }

        yield new CreateProjectCommand($command->key, $command->label);
    }
}
