<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How a short-lived container ended: its exit code, none when it still ran at its time limit, what it printed, and
 * whether it ran out of memory.
 */
final class ContainerResult extends JournalDto
{
    /**
     * @param  Option<int>  $exitCode
     * @param  string  $output  all it printed, or only its answer when the errors stand apart
     * @param  Option<string>  $errors  none when the output holds them too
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
}
