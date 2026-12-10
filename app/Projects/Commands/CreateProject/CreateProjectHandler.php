<?php

declare(strict_types=1);

namespace App\Projects\Commands\CreateProject;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
