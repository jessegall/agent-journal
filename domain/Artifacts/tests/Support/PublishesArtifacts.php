<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Data\PublishArtifactData;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Dto\StagedFile;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactPublisher;
use Domain\Artifacts\Support\ArtifactStaging;
use Illuminate\Support\Facades\Storage;

/**
 * Publishes versions of artifacts on a disk of the test's own.
 */
trait PublishesArtifacts
{
    use FakesStillContainer;
    use SeedsArtifacts;

    /**
     * An artifact.json that names the screens, as one file of a publish.
     *
     * @param  string  ...$screens
     * @return array{path: string, text: string}
     */
    private function index(string ...$screens): array
    {
        $named = array_map(static fn (string $name): array => [
            'name' => $name,
            'title' => ucfirst($name),
        ], $screens);

        return [
            'path' => 'artifact.json',
            'text' => json_encode(['rows' => [['screens' => $named]]], JSON_THROW_ON_ERROR),
        ];
    }

    /**
     * Publishes the files on the version, as the actor.
     *
     * @param  Actor  $actor
     * @param  string  $artifactId
     * @param  int  $basedOn
     * @param  list<array<string, mixed>>  $files  each as the values of one published file
     * @param  list<string>  $removed
     * @param  string  $change
     * @param  list<string>  $inProgress
     * @return ArtifactResource
     */
    private function publish(
        Actor $actor,
        string $artifactId,
        int $basedOn,
        array $files,
        array $removed = [],
        string $change = 'Changed the screens.',
        array $inProgress = [],
    ): ArtifactResource {
        if ($this->containers === []) {
            $this->fakeStillContainer();
        }

        $files = array_map(static fn (array $file): SentFileData => SentFileData::new(...$file), $files);
        $data = PublishArtifactData::new($basedOn, $files, $change, $removed, $inProgress);

        return $this->asActor($actor, fn (): ArtifactResource => $this->app->make(ArtifactPublisher::class)->publish(
            Artifact::query()->findOrFail($artifactId),
            $data,
        ));
    }

    /**
     * Keeps the files with room taken for each, as a publish does before its version is made.
     *
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @param  list<SentFileData>  $files
     * @return list<StagedFile>
     */
    private function stage(Actor $actor, Artifact $artifact, array $files): array
    {
        $staging = $this->app->make(ArtifactStaging::class);

        return $this->asActor($actor, static fn (): array => $staging->reserve(
            $artifact,
            $staging->hold($artifact, $actor, [], $files),
        ));
    }

    /**
     * Each file of the version by its name, as the bytes it holds.
     *
     * @param  string  $artifactId
     * @param  int  $version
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
     * How many files the disk of artifacts holds, without the finished screens.
     */
    private function filesOnDisk(): int
    {
        $disk = Storage::disk('artifacts');

        return count(array_filter(
            $disk->allFiles(),
            static fn (string $path): bool => ! str_starts_with((string) $disk->get($path), '<!DOCTYPE html>'),
        ));
    }
}
