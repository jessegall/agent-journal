<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactVersion;

/**
 * Moves an artifact on to its next version, or says who was first.
 */
final readonly class ArtifactVersionWriter
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The next version, without its files; refused when the artifact no longer stands at the one it is based on.
     */
    public function next(Artifact $artifact, Actor $actor, NextVersionData $data): ArtifactVersion
    {
        if (! $artifact->advanceFrom($data)) {
            throw $this->lost($artifact, $data->basedOn);
        }

        return ArtifactVersion::create($artifact, $actor, $data->change);
    }

    /**
     * The refusal with who published first and which files changed since the version the change was made on.
     */
    private function lost(Artifact $artifact, int $basedOn): ArtifactRefused
    {
        $current = Artifact::query()->findOrFail($artifact->id);

        foreach ($current->versionNumbered($basedOn + 1)->orElse($current->versionNumbered($current->version)) as $first) {
            return ArtifactRefused::changedMeanwhile(
                $this->names->nameOrGone($first->actor_id),
                $first->number,
                self::changedBetween($current, $basedOn, $current->version),
            );
        }

        return ArtifactRefused::versionMissing($basedOn);
    }

    /**
     * The names of the files that differ between the two versions.
     *
     * @param  Artifact  $artifact
     * @param  int  $from
     * @param  int  $to
     * @return list<string>
     */
    private static function changedBetween(Artifact $artifact, int $from, int $to): array
    {
        $digestOf = static fn (ArtifactFile $file): string => $file->digest;
        $before = $artifact->filesAt($from)->map($digestOf)->all();
        $after = $artifact->filesAt($to)->map($digestOf)->all();
        $changed = array_keys(array_diff_assoc($after, $before) + array_diff_assoc($before, $after));

        sort($changed);

        return $changed;
    }
}
