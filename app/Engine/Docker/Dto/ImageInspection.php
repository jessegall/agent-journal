<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ExternalId;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * What Docker reports of an image: its id, the system and processor it runs on, its configuration and its layers.
 */
final class ImageInspection extends JournalDto
{
    /**
     * @param  string  $id  the image's content digest, such as sha256:d9e8…
     * @param  string  $os
     * @param  string  $architecture
     * @param  array<string, mixed>  $config  the image's own settings: its command, environment and working folder
     * @param  array{Type?: string, Layers?: list<string>}  $rootFs
     * @param  list<string>  $repoTags  the names Docker holds the image under; none once a newer build took its name
     */
    public function __construct(
        #[MapInputName('Id')]
        #[ExternalId('Docker')]
        public readonly string $id,
        #[MapInputName('Os')]
        public readonly string $os,
        #[MapInputName('Architecture')]
        public readonly string $architecture,
        #[MapInputName('Config')]
        #[RawData('as the Docker API answers it')]
        public readonly array $config,
        #[MapInputName('RootFS')]
        public readonly array $rootFs,
        #[MapInputName('RepoTags')]
        public readonly array $repoTags = [],
    ) {}

    /**
     * The value of the image's label, none when it has no such label.
     *
     * @param  string  $name
     * @return Option<string>
     */
    public function label(string $name): Option
    {
        return Option::fromValue($this->config['Labels'][$name] ?? null);
    }

    /**
     * The words the image starts its command with; none for an image without an entrypoint.
     *
     * @return Option<list<string>>
     */
    public function entrypoint(): Option
    {
        return Option::fromValue($this->config['Entrypoint'] ?? null);
    }

    /**
     * Whether a container of the image would get volumes of its own.
     */
    public function declaresVolumes(): bool
    {
        return isset($this->config['Volumes']) && $this->config['Volumes'] !== [];
    }

    /**
     * The platform the image runs on, such as linux/arm64.
     */
    public function platform(): string
    {
        return "{$this->os}/{$this->architecture}";
    }
}
