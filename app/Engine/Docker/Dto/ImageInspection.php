<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use App\Engine\Docker\Enums\VolumeLabel;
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
     * The user the image starts as, none for one that names none.
     *
     * @return Option<string>
     */
    public function user(): Option
    {
        return Option::fromValue($this->config['User'] ?? null);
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
     * What the image does without being asked, and the labels of the journal it carries, as one text: its health
     * check, the instructions it leaves for an image built on it, and each label whose name starts with the prefix. The
     * label of the installation is left out: an image only gets it from the journal that builds it.
     */
    public function standingOrders(string $labelPrefix): string
    {
        $labels = array_filter(
            (array) ($this->config['Labels'] ?? null),
            static fn (string $name): bool => str_starts_with($name, $labelPrefix)
                && $name !== VolumeLabel::Installation->value,
            ARRAY_FILTER_USE_KEY,
        );

        ksort($labels);

        return (string) json_encode([$this->config['Healthcheck'] ?? null, $this->config['OnBuild'] ?? null, $labels]);
    }

    /**
     * The image's environment variables whose text starts with one of these, sorted.
     *
     * @param  list<string>  $starts
     * @return list<string>
     */
    public function variablesStarting(array $starts): array
    {
        $found = array_filter(
            (array) ($this->config['Env'] ?? null),
            static fn (string $variable): bool => array_any(
                $starts,
                static fn (string $start): bool => str_starts_with($variable, $start),
            ),
        );

        sort($found);

        return $found;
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
