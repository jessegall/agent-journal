<?php

declare(strict_types=1);

namespace App\Events\Connections;

/**
 * The host recorded the release it runs; when that release is the one it waited on, the upgrade instruction that
 * brought it comes along.
 */
final readonly class HostReleaseRecorded implements ConnectionEvent
{
    public function __construct(
        public string $hostId,
        public string $release,
        public string|null $matchedInstructionId,
    ) {}
}
