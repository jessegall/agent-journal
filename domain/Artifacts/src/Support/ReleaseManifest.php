<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Models\ArtifactReleaseScreen;

/**
 * The one SHA-256 of everything a person approves: the version, the address, the words, each file and both writers.
 */
final readonly class ReleaseManifest
{
    /**
     * @param  ArtifactRelease  $release
     * @param  list<ReleaseScreen>  $screens
     * @return string
     */
    public function of(ArtifactRelease $release, array $screens): string
    {
        $manifest = [
            'version' => $release->version,
            'origin' => $release->origin,
            'door' => $release->door->value,
            'type' => $release->type->value,
            'title' => $release->title,
            'rules' => [$release->private_rules, $release->writer_rules],
            'screens' => array_map(static fn (ReleaseScreen $screen): array => [
                $screen->position,
                $screen->caption,
                $screen->width,
                $screen->height,
                $screen->length,
                $screen->digest,
            ], $screens),
        ];

        return hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * The manifest of the copy with the screens it has stored.
     */
    public function ofStored(ArtifactRelease $release): string
    {
        return $this->of($release, ArtifactReleaseScreen::screensOf($release->id));
    }
}
