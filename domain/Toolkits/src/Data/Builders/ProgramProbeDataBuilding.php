<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ProgramProbeData;
use Domain\Toolkits\Enums\ProbeStatus;

/**
 * Builds a ProgramProbeData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ProgramProbeDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'isEssential',
        'tool',
        'alias',
        'expectedPath',
        'resolvedPath',
        'status',
        'exitCode',
        'elapsedMs',
        'droppedBytes',
        'droppedLines',
    ];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the is essential set.
     *
     * @param  bool  $isEssential
     * @return self
     */
    public function isEssential(bool $isEssential): self
    {
        return $this->with('isEssential', $isEssential);
    }

    /**
     * The builder with the tool set.
     *
     * @param  string  $tool
     * @return self
     */
    public function tool(string $tool): self
    {
        return $this->with('tool', $tool);
    }

    /**
     * The builder with the alias set.
     *
     * @param  string  $alias
     * @return self
     */
    public function alias(string $alias): self
    {
        return $this->with('alias', $alias);
    }

    /**
     * The builder with the expected path set.
     *
     * @param  string  $expectedPath
     * @return self
     */
    public function expectedPath(string $expectedPath): self
    {
        return $this->with('expectedPath', $expectedPath);
    }

    /**
     * The builder with the resolved path set.
     *
     * @param  Option<string>|string  $resolvedPath
     * @return self
     */
    public function resolvedPath(mixed $resolvedPath): self
    {
        return $this->with('resolvedPath', $resolvedPath);
    }

    /**
     * The builder with the status set.
     *
     * @param  ProbeStatus  $status
     * @return self
     */
    public function status(ProbeStatus $status): self
    {
        return $this->with('status', $status);
    }

    /**
     * The builder with the exit code set.
     *
     * @param  Option<int>|int  $exitCode
     * @return self
     */
    public function exitCode(mixed $exitCode): self
    {
        return $this->with('exitCode', $exitCode);
    }

    /**
     * The builder with the elapsed ms set.
     *
     * @param  int  $elapsedMs
     * @return self
     */
    public function elapsedMs(int $elapsedMs): self
    {
        return $this->with('elapsedMs', $elapsedMs);
    }

    /**
     * The builder with the dropped bytes set.
     *
     * @param  int  $droppedBytes
     * @return self
     */
    public function droppedBytes(int $droppedBytes): self
    {
        return $this->with('droppedBytes', $droppedBytes);
    }

    /**
     * The builder with the dropped lines set.
     *
     * @param  int  $droppedLines
     * @return self
     */
    public function droppedLines(int $droppedLines): self
    {
        return $this->with('droppedLines', $droppedLines);
    }

    /**
     * The builder with the tail set.
     *
     * @param  Option<string>|string  $tail
     * @return self
     */
    public function tail(mixed $tail): self
    {
        return $this->with('tail', $tail);
    }

    /**
     * The ProgramProbeData of the values set; refused while a required value is missing.
     *
     * @return ProgramProbeData
     *
     * @throws BuildIncomplete
     */
    public function build(): ProgramProbeData
    {
        return $this->built(ProgramProbeData::class, self::REQUIRED);
    }
}
