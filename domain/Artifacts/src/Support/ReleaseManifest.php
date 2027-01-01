<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Dto\ReleasePlay;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Resources\ArtifactReleaseResource;

/**
 * The one SHA-256 of everything a person approves: the version, the address, the words, each file and both writers.
 */
final readonly class ReleaseManifest
{
    /**
     * @param  ArtifactReleaseResource  $release
     * @param  list<ReleaseScreen>  $screens
     * @param  Option<ReleasePlay>  $play
     * @return string
     */
    public function of(ArtifactReleaseResource $release, array $screens, Option $play = new None()): string
    {
        $manifest = [
            'version' => $release->version,
            'origin' => $release->origin,
            'door' => $release->door->value,
            'type' => $release->type->value,
            'title' => $release->title,
            'rules' => [$release->privateRules->getOrElse(null), $release->writerRules],
            'screens' => array_map(static fn (ReleaseScreen $screen): array => [
                $screen->position,
                $screen->caption,
                $screen->width,
                $screen->height,
                $screen->length,
                $screen->digest,
            ], $screens),
        ];

        // Counted only when there is one, so a copy without it keeps the hash it has.
        foreach ($play as $file) {
            $manifest['play'] = [$file->length, $file->digest];
        }

        return hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }
}
