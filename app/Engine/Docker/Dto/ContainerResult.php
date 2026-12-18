<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * How a short-lived container ended: its exit code, none when it still ran at its time limit, and what it printed.
 */
final class ContainerResult extends JournalDto
{
    /**
     * @param  Option<int>  $exitCode
     * @param  string  $output
     */
    public function __construct(
        public readonly Option $exitCode,
        public readonly string $output,
    ) {}

    /**
     * Whether the container still ran when its time was up.
     */
    public function isTimedOut(): bool
    {
        return $this->exitCode->isEmpty();
    }

    /**
     * Whether the container ended with the code.
     */
    public function hasExitedWith(int $code): bool
    {
        return $this->exitCode->filter(static fn (int $exitCode): bool => $exitCode === $code)->isDefined();
    }
}
