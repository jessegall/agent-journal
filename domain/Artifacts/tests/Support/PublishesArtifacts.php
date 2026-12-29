<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactPublisher;
use Illuminate\Support\Facades\Storage;

/**
 * Publishes versions of artifacts on a disk of the test's own.
 */
trait PublishesArtifacts
{
    use SeedsArtifacts;

    /**
     * Publishes the files on the version, as the actor.
     *
     * @param  Actor  $actor
     * @param  string  $artifactId
     * @param  int  $basedOn
     * @param  list<array<string, mixed>>  $files  each as the values of one published file
     * @param  list<string>  $removed
     * @return ArtifactResource
     */
    private function publish(
        Actor $actor,
        string $artifactId,
        int $basedOn,
        array $files,
        array $removed = [],
    ): ArtifactResource {
        $files = array_map(static fn (array $file): SentFileData => SentFileData::new(...$file), $files);
        $data = PublishArtifactData::new($basedOn, $files, 'Changed the screens.', $removed);

        return $this->asActor($actor, fn (): ArtifactResource => $this->app->make(ArtifactPublisher::class)->publish(
            Artifact::query()->findOrFail($artifactId),
            $data,
        ));
    }

    /**
     * Each file of the version by its name, as the bytes it holds.
     *
     * @return array<string, string>
     */
    private function contentsOf(string $artifactId, int $version): array
    {
        $disk = $this->app->make(ArtifactDisk::class);

        return Artifact::query()->findOrFail($artifactId)->filesAt($version)
            ->map(static fn (ArtifactFile $file): string => $disk->read($file->digest))
            ->sortKeys()
            ->all();
    }

    /**
     * How many files the disk of artifacts holds.
     */
    private function filesOnDisk(): int
    {
        return count(Storage::disk('artifacts')->allFiles());
    }
}
