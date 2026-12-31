<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Filesystem\Filesystem;

/**
 * Keeps which files each image of the journal was built from, so one whose files stayed the same is not built again.
 */
final readonly class ImageBuildLog
{
    public function __construct(
        private Repository $cache,
        private Filesystem $files,
    ) {}

    /**
     * Whether the image Docker holds was built from the files as they are now.
     *
     * @param  DockerImage  $image
     * @param  Option<ImageInspection>  $held
     * @return bool
     */
    public function isCurrent(DockerImage $image, Option $held = new None()): bool
    {
        return $held
            ->filter($this->isBuiltAs($image, ?))
            ->isDefined();
    }

    /**
     * Notes that the image Docker holds was just built from the files as they are now.
     */
    public function note(DockerImage $image, ImageInspection $built): void
    {
        $this->cache->forever(self::keyOf($image), $this->sourceOf($image, $built));
    }

    /**
     * Whether the last build of the image left this one, from the same files.
     */
    private function isBuiltAs(DockerImage $image, ImageInspection $found): bool
    {
        return $this->cache->get(self::keyOf($image)) === $this->sourceOf($image, $found);
    }

    /**
     * The id of the image with one short text for its Dockerfile, every file beside that and each it shares.
     */
    private function sourceOf(DockerImage $image, ImageInspection $found): string
    {
        $parts = [$image->dockerfileName()];

        foreach ($this->files->allFiles($image->contextFolder(), hidden: true) as $file) {
            $parts[] = $file->getRelativePathname();
            $parts[] = $this->files->hash($file->getPathname(), 'sha256');
            $parts[] = sprintf('%04o', PackedFileMode::of((int) octdec((string) $this->files->chmod($file->getPathname()))));
        }

        $dockerfile = $this->files->get($image->dockerfile());

        foreach (SharedBuildFiles::namedIn($dockerfile) as $name => $path) {
            $parts[] = $name;
            $parts[] = $this->files->hash($path, 'sha256');
        }

        return implode('@', [$found->id, hash('sha256', implode("\n", $parts))]);
    }

    /**
     * Where the last build of the image is kept.
     */
    private static function keyOf(DockerImage $image): string
    {
        return "docker.image-build:{$image->name()}";
    }
}
