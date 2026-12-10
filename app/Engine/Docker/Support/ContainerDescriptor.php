<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Docker\Dtos\ContainerInspection;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Docker\Exceptions\MountReportInvalid;

/**
 * What a container is asked to be, in the same shape whether read from the start the journal asked for or from what
 * Docker reports: image, command, working folder, the journal's labels and every mount. Its digest goes onto the
 * container as a label when it is made, so a later look shows whether the container is still the one asked for.
 *
 * @deprecated
 */
final readonly class ContainerDescriptor
{
    /**
     * The label that carries the digest of what the container was asked to be.
     */
    public const string LABEL = 'journal.start';

    /**
     * The journal's own labels; an image's labels are not the journal's to compare.
     */
    private const string LABEL_PREFIX = 'journal.';

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $labels
     * @param  list<string>  $mounts
     */
    private function __construct(
        private string $image,
        private array $command,
        private string $workingFolder,
        private array $labels,
        private array $mounts,
    ) {}

    public static function ofStart(ContainerStart $start): self
    {
        $mounts = array_map(self::requestedMount(...), $start->mounts);

        return self::described($start->image, $start->command, (string) $start->workingFolder, $start->labels, $mounts);
    }

    public static function ofInspection(ContainerInspection $inspection): self
    {
        $config = $inspection->config;
        $mounts = array_map(self::reportedMount(...), $inspection->mounts);

        return self::described($config->image, $config->command, $config->workingFolder, $config->labels, $mounts);
    }

    /**
     * Whether the digest a container carries describes it: a start that named no working folder left Docker to
     * choose one, so the folder Docker reports then counts as none.
     */
    public function isDescribedBy(string $digest): bool
    {
        $withoutFolder = new self($this->image, $this->command, '', $this->labels, $this->mounts);

        return $digest === $this->digest() || $digest === $withoutFolder->digest();
    }

    public function digest(): string
    {
        $described = [
            $this->image,
            $this->command,
            $this->workingFolder,
            $this->labels,
            $this->mounts,
        ];

        return hash('sha256', json_encode($described, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $labels
     * @param  list<string>  $mounts
     */
    private static function described(
        string $image,
        array $command,
        string $workingFolder,
        array $labels,
        array $mounts,
    ): self {
        $declaredLabels = array_filter($labels, self::isComparedLabel(...), ARRAY_FILTER_USE_KEY);
        ksort($declaredLabels);
        sort($mounts);

        return new self($image, $command, $workingFolder, $declaredLabels, $mounts);
    }

    private static function isComparedLabel(string $key): bool
    {
        return str_starts_with($key, self::LABEL_PREFIX) && $key !== self::LABEL;
    }

    private static function requestedMount(Mount $mount): string
    {
        $source = $mount->type === MountType::Tmpfs ? '' : $mount->source;
        $access = $mount->isReadOnly ? 'ro' : 'rw';

        return "{$mount->type->value}|{$source}|{$mount->target}|{$access}";
    }

    /**
     * @param  array<string, mixed>  $reported
     */
    private static function reportedMount(array $reported): string
    {
        $type = (string) ($reported['Type'] ?? throw MountReportInvalid::field('Type'));
        $source = MountType::from($type)->sourceIn($reported);
        $access = ($reported['RW'] ?? throw MountReportInvalid::field('RW')) === true ? 'rw' : 'ro';
        $target = (string) ($reported['Destination'] ?? throw MountReportInvalid::field('Destination'));

        return "{$type}|{$source}|{$target}|{$access}";
    }
}
