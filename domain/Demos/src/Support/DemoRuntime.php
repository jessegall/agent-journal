<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\KeptImageSource;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Options\Option;
use Override;

/**
 * The one image demos run on, as the agents' Docker holds it.
 */
final readonly class DemoRuntime implements KeptImageSource
{
    public const string IMAGE =
        'node:24-bookworm-slim@sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202';

    public function __construct(private DockerService $docker) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keptImages(): array
    {
        return [self::IMAGE];
    }

    /**
     * The installed image; none when it is missing or declares volumes.
     *
     * @return Option<ImageInspection>
     */
    public function installed(): Option
    {
        return $this->docker->inspectImage(self::IMAGE)
            ->filterNot(static fn (ImageInspection $image): bool => $image->declaresVolumes());
    }

    /**
     * Fetches the image when it is missing.
     */
    public function install(int $seconds): void
    {
        if ($this->installed()->isEmpty()) {
            $this->docker->fetchImage(self::IMAGE, $seconds);
        }
    }
}
