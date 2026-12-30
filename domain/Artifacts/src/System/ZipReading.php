<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\Option;
use Domain\Artifacts\Dto\HeldUpload;
use Domain\Artifacts\Support\ArtifactLimits;
use Illuminate\Support\Number;

/**
 * What the reading of one zip has gathered so far.
 */
final class ZipReading
{
    public int $bytes = 0;

    /**
     * Whether all files together hold more than one version may, so no more are read.
     */
    public bool $isFull = false;

    /**
     * @var array<string, HeldUpload>
     */
    public array $files = [];

    /**
     * @var list<SystemLine>
     */
    public array $faults = [];

    /**
     * @var list<SystemLine>
     */
    public array $leftOut = [];

    /**
     * @var array<string, true> the names that were refused for their size, which are not missing
     */
    public array $oversized = [];

    public function __construct(public readonly int $count) {}

    /**
     * Notes a fault, up to the most a zip is told of.
     */
    public function refuse(SystemLine $fault): void
    {
        if (count($this->faults) < ArtifactLimits::ZIP_FAULT_LIMIT) {
            $this->faults[] = $fault;
        }
    }

    /**
     * Reads no more, as all files together hold more than one version may.
     */
    public function refuseAsFull(): void
    {
        $this->isFull = true;

        $this->refuse(SystemLine::of('too_large_unpacked', Number::fileSize(ArtifactLimits::VERSION_BYTE_LIMIT)));
    }

    /**
     * The file of the name; none when the zip has none that could be kept.
     *
     * @param  string  $name
     * @return Option<HeldUpload>
     */
    public function fileNamed(string $name): Option
    {
        return Option::fromValue($this->files[$name] ?? null);
    }

    /**
     * Whether the file of the name was refused for its size.
     */
    public function isOversized(string $name): bool
    {
        return isset($this->oversized[$name]);
    }
}
