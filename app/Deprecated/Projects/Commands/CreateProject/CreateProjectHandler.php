<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\CreateProject;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Illuminate\Support\Collection;
use PhpOption\Option;
use App\Deprecated\Projects\Commands\CreateProject\CreateProjectCommand;

/**
 * Finds the project of the key, or makes it, with the end of its id added to its folder name when another project's
 * folder has that name.
 *
 * @deprecated
 */
final readonly class CreateProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Option<Project>>  $sameKey
     * @param  ProjectResolver<Collection<int, Project>>  $sameFolderName
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProjectResolver $sameKey,

        #[Many]
        private ProjectResolver $sameFolderName,

    ) {}

    public function handle(CreateProjectCommand $command): Project
    {
        $existing = $this->sameKey->withKey($command->key)->resolve();

        if ($existing->isDefined()) {
            return $existing->get();
        }

        $isFolderNameTaken = $this->sameFolderName->withFolderName($command->folderName())->exists();

        return Project::create($command->key, $command->label, $isFolderNameTaken);
    }
}
