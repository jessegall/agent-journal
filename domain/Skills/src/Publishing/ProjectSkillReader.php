<?php

declare(strict_types=1);

namespace Domain\Skills\Publishing;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use Domain\Skills\Support\SkillFolderName;

/**
 * Reads which skills an actor's project brings itself, in the folders its driver reads them from.
 */
final readonly class ProjectSkillReader
{
    public function __construct(
        private ActorDriverReader $drivers,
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

        foreach ($this->drivers->containerProviderOf($actor) as $provider) {
            $paths = $this->files->list($actor, $provider->files()->skillFolders(), SkillFileSource::FILE_NAME);

            foreach ($paths as $path) {
                $folderName = SkillFolderName::of(basename(dirname($path)));

                $skillPaths[$folderName] = $path;
            }
        }

        return $skillPaths;
    }
}
