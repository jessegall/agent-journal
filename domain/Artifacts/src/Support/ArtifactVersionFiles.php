<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Support\Collection;

/**
 * Gathers the files of a new version: those of an earlier one and those of the publish.
 */
final readonly class ArtifactVersionFiles
{
    public function __construct(private ArtifactUploadAccess $uploads) {}

    /**
     * The files of a kept version by their names.
     *
     * @param  Artifact  $artifact
     * @param  int  $number
     * @return Collection<string, ArtifactFile>
     */
    public function keptAt(Artifact $artifact, int $number): Collection
    {
        if ($artifact->versionNumbered($number)->isEmpty()) {
            throw ArtifactRefused::versionMissing($number);
        }

        return $artifact->filesAt($number);
    }

    /**
     * The files of the version before that stay as they are.
     *
     * @param  PublishArtifactCommand  $command
     * @param  array<string, ArtifactFile>  $base
     * @return array<string, ArtifactFile>
     */
    public function carriedOf(PublishArtifactCommand $command, array $base): array
    {
        $given = array_column($command->files, 'path');

        foreach (array_diff_key($given, array_unique($given)) as $path) {
            throw ArtifactRefused::twice($path);
        }

        foreach ($command->removed as $path) {
            if (in_array($path, $given, true)) {
                throw ArtifactRefused::twice($path);
            }

            if (! array_key_exists($path, $base)) {
                throw ArtifactRefused::fileMissing($path);
            }
        }

        return array_diff_key($base, array_flip([...$given, ...$command->removed]));
    }

    /**
     * Gives the version the room the actor holds for each file of the command, and asks once more for the right to the
     * chat a file came from.
     *
     * @param  PublishArtifactCommand  $command
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @param  ArtifactVersion  $version
     * @return list<ArtifactFile>
     */
    public function attach(
        PublishArtifactCommand $command,
        Artifact $artifact,
        Actor $actor,
        ArtifactVersion $version,
    ): array {
        $held = ArtifactFile::query()->reservedBy($actor, $artifact->id)
            ->forDigests(array_column($command->files, 'digest'))
            ->inParts()
            ->collect()
            ->groupBy('digest')
            ->map(static fn ($files): array => $files->values()->all())
            ->all();

        $attached = [];

        foreach ($command->files as $staged) {
            $attached[] = $this->attachOne($staged, $actor, $version, $held);
        }

        return $attached;
    }

    /**
     * Gives the version one held file.
     *
     * @param  StagedFile  $staged
     * @param  Actor  $actor
     * @param  ArtifactVersion  $version
     * @param  array<string, list<ArtifactFile>>  $held  the room held, by digest; what is taken leaves it
     * @return ArtifactFile
     */
    private function attachOne(StagedFile $staged, Actor $actor, ArtifactVersion $version, array &$held): ArtifactFile
    {
        $file = array_shift($held[$staged->digest]) ?? throw ArtifactRefused::expired($staged->path);

        foreach ($file->upload_id as $uploadId) {
            $this->uploads->uploadFor($actor, $uploadId, $staged->path);
        }

        if (! $file->attachTo($version, $staged->path)) {
            throw ArtifactRefused::expired($staged->path);
        }

        return $file;
    }
}
