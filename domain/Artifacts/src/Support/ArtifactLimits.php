<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

/**
 * How much one version and one call of an artifact may hold.
 */
final readonly class ArtifactLimits
{
    public const int FILE_LIMIT = 512;

    public const int SCREEN_LIMIT = 60;

    public const int FILE_BYTE_LIMIT = 10 * 1024 * 1024;

    public const int VERSION_BYTE_LIMIT = 64 * 1024 * 1024;

    public const int CALL_BYTE_LIMIT = 5 * 1024 * 1024;
}
