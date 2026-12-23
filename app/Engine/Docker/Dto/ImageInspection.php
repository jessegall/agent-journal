<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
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
        public readonly array $config,
        #[MapInputName('RootFS')]
        public readonly array $rootFs,
        #[MapInputName('RepoTags')]
        public readonly array $repoTags = [],
    ) {}

    /**
     * The platform the image runs on, such as linux/arm64.
     */
    public function platform(): string
    {
        return "{$this->os}/{$this->architecture}";
    }
}
