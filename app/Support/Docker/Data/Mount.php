<?php

declare(strict_types=1);

namespace App\Support\Docker\Data;

use App\Support\Docker\Enums\MountType;
use Spatie\LaravelData\Dto;

/**
 * What a container sees at one path, read-only or writable: a folder of the daemon's machine (an absolute source), a
 * named volume (any other source), or an empty folder that masks what lies beneath it. A bind never takes along the
 * mounts under its source, so a container sees exactly the folder it was given.
 */
final class Mount extends Dto
{
    public readonly MountType $type;

    public function __construct(
        public readonly string $source,
        public readonly string $target,
        public readonly bool $isReadOnly,
        MountType|null $type = null,
    ) {
        $this->type = $type ?? (str_starts_with($source, '/') ? MountType::Bind : MountType::Volume);
    }

    /**
     * An empty read-only folder at the path, which hides whatever the container would otherwise see there.
     */
    public static function mask(string $target): self
    {
        return new self('', $target, true, MountType::Tmpfs);
    }

    /**
     * The mount as the Engine API's HostConfig.Mounts takes it.
     *
     * @return array<string, mixed>
     */
    public function toEngine(): array
    {
        return match ($this->type) {
            MountType::Bind => [
                'Type' => 'bind',
                'Source' => $this->source,
                'Target' => $this->target,
                'ReadOnly' => $this->isReadOnly,
                'BindOptions' => [
                    'NonRecursive' => true,
                ],
            ],
            MountType::Volume => [
                'Type' => 'volume',
                'Source' => $this->source,
                'Target' => $this->target,
                'ReadOnly' => $this->isReadOnly,
            ],
            MountType::Tmpfs => [
                'Type' => 'tmpfs',
                'Target' => $this->target,
                'ReadOnly' => $this->isReadOnly,
            ],
        };
    }

    /**
     * Whether a mount Docker reports for a container is this one: the same type, source, target and access.
     *
     * @param  array<string, mixed>  $reported
     */
    public function isReportedAs(array $reported): bool
    {
        $source = $this->type === MountType::Volume ? ($reported['Name'] ?? '') : ($reported['Source'] ?? '');

        return ($reported['Type'] ?? '') === $this->type->value
            && ($reported['Destination'] ?? '') === $this->target
            && ($reported['RW'] ?? true) === ! $this->isReadOnly
            && ($this->type === MountType::Tmpfs || $source === $this->source);
    }
}
