<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PublishArtifact;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Dto\SystemSwitch;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;

/**
 * Gives an artifact a new version from files whose bytes are kept already.
 *
 * @extends ArtifactCommand<ArtifactResource>
 */
final readonly class PublishArtifactCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $artifactId
     * @param  int  $basedOn  the version the changes were made on; 0 for the first
     * @param  list<StagedFile>  $files
     * @param  list<string>  $removed
     * @param  string  $change
     * @param  list<ScreenPlan>  $screens
     * @param  Option<SystemSwitch>  $system  the design system it is drawn with from here on, when that changes
     * @param  list<string>  $inProgress  the names of the screens the publisher still works on, or * for all
     */
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public int $basedOn,
        public array $files,
        public array $removed,
        public string $change,
        public array $screens,
        public Option $system = new None(),
        public array $inProgress = [],
    ) {}

    /**
     * The files of the base version that carry over; refused for a path that is given twice or a removed one it lacks.
     *
     * @param  array<string, mixed>  $base  by path
     * @return array<string, mixed>
     */
    public function carriedFrom(array $base): array
    {
        $given = array_column($this->files, 'path');

        foreach (array_diff_key($given, array_unique($given)) as $path) {
            throw ArtifactRefused::twice($path);
        }

        foreach ($this->removed as $path) {
            if (in_array($path, $given, true)) {
                throw ArtifactRefused::twice($path);
            }

            if (! array_key_exists($path, $base)) {
                throw ArtifactRefused::fileMissing($path);
            }
        }

        return array_diff_key($base, array_flip([...$given, ...$this->removed]));
    }
}
