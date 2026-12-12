<?php

declare(strict_types=1);

namespace App\Engine\Testing;

/**
 * What a shell script printed and how it ended.
 */
final readonly class ShellRun
{
    public function __construct(
        public int $exitCode,
        public string $output,
        public string $errorOutput,
    ) {}

    /**
     * Whether the script ended with exit code 0.
     */
    public function hasSucceeded(): bool
    {
        return $this->exitCode === 0;
    }
}
