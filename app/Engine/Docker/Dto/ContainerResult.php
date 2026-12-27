<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How a short-lived container ended: its exit code, none when it still ran at its time limit, its answer, the errors it
 * printed and whether it ran out of memory.
 */
final class ContainerResult extends JournalDto
{
    /**
     * @param  Option<int>  $exitCode
     * @param  string  $output
     * @param  Option<string>  $errors
     * @param  bool  $isOutOfMemory
     */
    public function __construct(
        public readonly Option $exitCode,
        public readonly string $output,
        public readonly Option $errors = new None(),
        public readonly bool $isOutOfMemory = false,
    ) {}

    /**
     * Whether the container ended with the code.
     */
    public function hasExitedWith(int $code): bool
    {
        return $this->exitCode->filter(static fn (int $exitCode): bool => $exitCode === $code)->isDefined();
    }

    /**
     * All it printed: its answer, then its errors.
     */
    public function printed(): string
    {
        return implode([$this->output, ...$this->errors]);
    }
}
