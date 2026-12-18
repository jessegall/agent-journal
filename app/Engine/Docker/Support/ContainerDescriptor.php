<?php

declare(strict_types=1);

namespace App\Engine\Docker\Support;

use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Docker\Exceptions\MountReportInvalid;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a container is started with, in the same shape whether read from the start the journal requested or from what
 * Docker reports: image, command, working folder, the journal's labels and every mount. Its digest is set on the
 * container as a label when it is made, so a later comparison shows whether the container is still the one requested.
 */
final readonly class ContainerDescriptor
{
    /**
     * The label that carries the digest of what the container was started with.
     */
    public const string LABEL = 'journal.start';

    /**
     * The journal's own labels; an image's labels are not the journal's to compare.
     */
    private const string LABEL_PREFIX = 'journal.';

    /**
     * @param  string  $image
     * @param  list<string>  $command
     * @param  array<string, string>  $labels
     * @param  list<string>  $mounts
     * @param  Option<string>  $workingFolder  none when the image's own folder is used
     */
    private function __construct(
        private string $image,
        private array $command,
        private array $labels,
        private array $mounts,
        private Option $workingFolder = new None(),
    ) {}

    /**
     * Describes what a start requests.
     */
    public static function ofStart(ContainerStart $start): self
    {
        $mounts = array_map(self::requestedMount(...), $start->mounts);
        $workingFolder = Option::fromValue($start->workingFolder);

        return self::described($start->image, $start->command, $start->labels, $mounts, $workingFolder);
    }

    /**
     * Describes what Docker reports of a container.
     */
    public static function ofInspection(ContainerInspection $inspection): self
    {
        $config = $inspection->config;
        $mounts = array_map(self::reportedMount(...), $inspection->reportedMounts());
        $workingFolder = $config->workingFolder->flatMap(Option::fromText(...));

        return self::described($config->image, $config->command, $config->labels, $mounts, $workingFolder);
    }

    /**
     * Whether the digest a container carries describes it: a start that named no working folder left Docker to
     * choose one, so the folder Docker reports then counts as none.
     */
    public function isDescribedBy(string $digest): bool
    {
        $withoutFolder = new self($this->image, $this->command, $this->labels, $this->mounts);

        return $digest === $this->digest() || $digest === $withoutFolder->digest();
    }

    /**
     * The digest of the description.
     */
    public function digest(): string
    {
        $described = [
            $this->image,
            $this->command,
            $this->workingFolder->getOrElse(null),
            $this->labels,
            $this->mounts,
        ];

        return hash('sha256', json_encode($described, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /**
     * The description of an image, command, folder, labels and mounts, with the compared labels sorted.
     *
     * @param  string  $image
     * @param  list<string>  $command
     * @param  array<string, string>  $labels
     * @param  list<string>  $mounts
     * @param  Option<string>  $workingFolder
     * @return self
     */
    private static function described(
        string $image,
        array $command,
        array $labels,
        array $mounts,
        Option $workingFolder = new None(),
    ): self {
        $declaredLabels = array_filter($labels, self::isComparedLabel(...), ARRAY_FILTER_USE_KEY);

        ksort($declaredLabels);

        sort($mounts);

        return new self($image, $command, $declaredLabels, $mounts, $workingFolder);
    }

    /**
     * Whether the label counts toward what describes a container.
     */
    private static function isComparedLabel(string $key): bool
    {
        return str_starts_with($key, self::LABEL_PREFIX) && $key !== self::LABEL;
    }

    /**
     * The mount a start names, as one line to compare.
     */
    private static function requestedMount(Mount $mount): string
    {
        $access = $mount->isReadOnly ? 'ro' : 'rw';

        return self::mountLine($mount->type->value, $mount->target, $access, $mount->namedSource(), $mount->subpath);
    }

    /**
     * The mount Docker reports, as one line to compare.
     *
     * @param  array<string, mixed>  $reported
     * @return string
     */
    private static function reportedMount(array $reported): string
    {
        $type = (string) ($reported['Type'] ?? throw MountReportInvalid::field('Type'));
        $source = MountType::from($type)->sourceIn($reported);
        $access = ($reported['RW'] ?? throw MountReportInvalid::field('RW')) === true ? 'rw' : 'ro';
        $target = (string) ($reported['Destination'] ?? throw MountReportInvalid::field('Destination'));
        $subpath = Option::fromArraysText($reported, 'Subpath');

        return self::mountLine($type, $target, $access, $source, $subpath);
    }

    /**
     * One mount as one line to compare, its missing source or folder inside a volume left empty.
     *
     * @param  string  $type
     * @param  string  $target
     * @param  string  $access
     * @param  Option<string>  $source
     * @param  Option<mixed>  $subpath
     * @return string
     */
    private static function mountLine(
        string $type,
        string $target,
        string $access,
        Option $source = new None(),
        Option $subpath = new None(),
    ): string {
        $line = [
            $type,
            $source->getOrElse(null),
            $target,
            $access,
            $subpath->getOrElse(null),
        ];

        return json_encode($line, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
