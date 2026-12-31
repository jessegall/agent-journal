<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\ImageBuildLog;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The image of the browser: only the installation a user asked for builds it.
 */
final readonly class BrowserImage
{
    public const string NAME = 'journal-screenshots';

    public const string DOCKERFILE = 'domain/Screenshots/screenshot.Dockerfile';

    public function __construct(private DockerService $docker, private ImageBuildLog $builds) {}

    /**
     * The id of the image Docker holds for this version of its files; none before its installation and after they
     * changed.
     *
     * @return Option<string>
     */
    public function installedId(): Option
    {
        $image = $this->image();

        return $this->docker->inspectImage(self::NAME)
            ->filter(fn (ImageInspection $held): bool => $this->builds->isCurrent($image, new Some($held)))
            ->map(static fn (ImageInspection $held): string => $held->id);
    }

    /**
     * Builds the image, which downloads the browser.
     *
     * @throws ImageBuildFailed
     */
    public function install(): void
    {
        $this->docker->buildImage($this->image());
    }

    /**
     * The image as it is built.
     */
    private function image(): DockerImage
    {
        return new DockerImage(self::NAME, base_path(self::DOCKERFILE));
    }
}
