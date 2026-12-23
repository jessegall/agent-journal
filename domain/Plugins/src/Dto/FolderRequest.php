<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use Carbon\CarbonImmutable;

/**
 * A request for the files of a linked folder: the check run it is for, the process on the user's machine that sends
 * them, and when it was made.
 */
final readonly class FolderRequest
{
    public function __construct(
        public string $runId,
        public string $processId,
        public CarbonImmutable $openedAt,
    ) {}

    /**
     * Whether the request was made longer ago than the seconds.
     */
    public function isOlderThan(int $seconds): bool
    {
        return $this->openedAt->addSeconds($seconds)->isPast();
    }
}
