<?php

declare(strict_types=1);

namespace App\Projects\Commands\CreateProject;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Makes the project, with the end of its id added to its folder name when another project's folder has that name.
 */
final readonly class CreateProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProjectResolver::WITH_FOLDER_NAME)]
        private ProjectResolver $projects,

    ) {}

    public function handle(CreateProjectCommand $command): Project
    {
        $isFolderNameTaken = $this->projects->exists();

        return Project::create($command->key, $command->label, $isFolderNameTaken);
    }
}
