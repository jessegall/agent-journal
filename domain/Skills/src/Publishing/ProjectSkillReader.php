<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorProgramReader;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use Domain\Skills\Support\SkillFolderName;

/**
 * Reads which skills an actor's project brings itself, in the folders its program reads them from.
 */
final readonly class ProjectSkillReader
{
    public function __construct(
        private ActorProgramReader $programs,
        private CheckoutFileReader $files,
    ) {}

    /**
     * The path of each of the project's skills, by the folder name it goes by.
     *
     * @param  Actor  $actor
     * @return array<string, string>
     */
    public function pathsOf(Actor $actor): array
    {
        $skillPaths = [];

        foreach ($this->programs->containerProviderOf($actor) as $provider) {
            foreach ($this->files->list($actor, $provider->skillFolders(), SkillFileSource::FILE_NAME) as $path) {
                $folderName = SkillFolderName::of(basename(dirname($path)));

                $skillPaths[$folderName] = $path;
            }
        }

        return $skillPaths;
    }
}
