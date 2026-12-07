<?php

declare(strict_types=1);

namespace App\Docker\Dtos;

use Carbon\CarbonImmutable;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Dto;

/**
 * A container's state as Docker inspects it: whether it runs, and the code it exited with once it stopped.
 */
final class ContainerState extends Dto
{
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        #[MapInputName('ExitCode')]
        public readonly int $exitCode,
        #[MapInputName('Status')]
        public readonly string $status,
        #[MapInputName('StartedAt')]
        public readonly string $startedAt = '',
    ) {}

    /**
     * Whether Docker made the container but nothing ever started it.
     */
    public function isCreatedOnly(): bool
    {
        return $this->status === 'created';
    }

    public function hasExited(): bool
    {
        return $this->status === 'exited' && $this->hasStartTime();
    }

    public function startTime(): CarbonImmutable|null
    {
        if (! $this->hasStartTime()) {
            return null;
        }

        return CarbonImmutable::parse($this->startedAt)->utc();
    }

    private function hasStartTime(): bool
    {
        return $this->startedAt !== '' && ! str_starts_with($this->startedAt, '0001-01-01');
    }

    /**
     * The exit code of a container whose command ended; none while it runs.
     *
     * @return Option<int>
     */
    public function endedExitCode(): Option
    {
        if ($this->isRunning()) {
            return None::create();
        }

        return Some::create($this->exitCode);
    }

    private function isRunning(): bool
    {
        return $this->isRunning;
    }
}
