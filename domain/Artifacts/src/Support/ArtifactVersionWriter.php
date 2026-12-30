<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Artifacts\Data\KeptVersionsData;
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
    public function __construct(private ActorNameReader $names, private Settings $settings) {}

    /**
     * Deletes the versions of the artifact beyond the newest ones it keeps.
     */
    public function trim(Artifact $artifact): void
    {
        $count = $this->settings->numberOf(ArtifactVersion::KEPT_EACH);
        $kept = KeptVersionsData::from(['count' => max(1, $count)]);

        $artifact->keepNewestVersions($kept);
    }

    /**
     * The next version, without its files; refused when the artifact no longer stands at the one it is based on.
     *
     * @param  Artifact  $artifact
     * @param  Actor  $actor
     * @param  NextVersionData  $data
     * @param  Option<array<string, ArtifactFile>>  $base  the files of that one, for a caller that read them
     * @return ArtifactVersion
     */
    public function next(
        Artifact $artifact,
        Actor $actor,
        NextVersionData $data,
        Option $base = new None(),
    ): ArtifactVersion {
        if (! $artifact->advanceFrom($data)) {
            throw $this->lost($artifact, $data->basedOn, $base);
        }

        return ArtifactVersion::create($artifact, $actor, $data->change);
    }

    /**
     * The refusal with who published first and which files changed since the version the change was made on.
     *
     * @param  Artifact  $artifact
     * @param  int  $basedOn
     * @param  Option<array<string, ArtifactFile>>  $base
     * @return ArtifactRefused
     */
    private function lost(Artifact $artifact, int $basedOn, Option $base = new None()): ArtifactRefused
    {
        $current = Artifact::query()->findOrFail($artifact->id);

        foreach ($this->firstAfter($current, $basedOn) as $first) {
            $before = $base->getOrCall(static fn (): array => $current->filesAt($basedOn)->all());

            return ArtifactRefused::changedMeanwhile(
                $this->names->nameOrGone($first->actor_id),
                $first->number,
                self::changedBetween($before, $current->filesAt($current->version)->all()),
            );
        }

        return ArtifactRefused::versionMissing($basedOn);
    }

    /**
     * The version published first after that one; the newest when it is no longer kept.
     *
     * @param  Artifact  $artifact
     * @param  int  $basedOn
     * @return Option<ArtifactVersion>
     */
    private function firstAfter(Artifact $artifact, int $basedOn): Option
    {
        foreach ($artifact->versionNumbered($basedOn + 1) as $first) {
            return new Some($first);
        }

        return $artifact->versionNumbered($artifact->version);
    }

    /**
     * The names of the files that differ between the two versions.
     *
     * @param  array<string, ArtifactFile>  $from
     * @param  array<string, ArtifactFile>  $to
     * @return list<string>
     */
    private static function changedBetween(array $from, array $to): array
    {
        $before = array_map(self::digestOf(...), $from);
        $after = array_map(self::digestOf(...), $to);
        $changed = array_keys(array_diff_assoc($after, $before) + array_diff_assoc($before, $after));

        sort($changed);

        return $changed;
    }

    /**
     * The digest of the file.
     */
    private static function digestOf(ArtifactFile $file): string
    {
        return $file->digest;
    }
}
