<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;

/**
 * A container's state as Docker inspects it: whether it runs, and the code it exited with once it stopped.
 */
final class ContainerState extends JournalDto
{
    /**
     * @param  bool  $isRunning
     * @param  int  $exitCode
     * @param  string  $status
     * @param  string  $startedAt
     * @param  Option<string>  $finishedAt  none when Docker reports no end
     * @param  bool  $isOutOfMemory  whether a program in it was ended for going beyond its memory
     */
    public function __construct(
        #[MapInputName('Running')]
        public readonly bool $isRunning,
        #[MapInputName('ExitCode')]
        public readonly int $exitCode,
        #[MapInputName('Status')]
        public readonly string $status,
        #[MapInputName('StartedAt')]
        public readonly string $startedAt,
        #[MapInputName('FinishedAt')]
        public readonly Option $finishedAt = new None(),
        #[MapInputName('OOMKilled')]
        public readonly bool $isOutOfMemory = false,
    ) {}

    /**
     * Whether the container's work is over: it was made and never started, or its command ended before the time.
     */
    public function isOverBefore(CarbonImmutable $time): bool
    {
        return $this->isCreatedOnly() || $this->hasExitedBefore($time);
    }

    /**
     * Whether Docker made the container but nothing ever started it.
     */
    private function isCreatedOnly(): bool
    {
        return $this->status === 'created';
    }

    /**
     * Whether the container's command has ended.
     */
    public function hasExited(): bool
    {
        return $this->status === 'exited' && ! str_starts_with($this->startedAt, '0001-01-01');
    }

    /**
     * Whether the container's command ended before the time.
     */
    private function hasExitedBefore(CarbonImmutable $time): bool
    {
        return $this->hasExited() && $this->hasFinishedBefore($time);
    }

    /**
     * Whether Docker reports the container's command ended before the time.
     */
    private function hasFinishedBefore(CarbonImmutable $time): bool
    {
        foreach ($this->finishedAt as $finishedAt) {
            return CarbonImmutable::parse($finishedAt)->isBefore($time);
        }

        return false;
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

    /**
     * Whether the container is running.
     */
    private function isRunning(): bool
    {
        return $this->isRunning;
    }
}
