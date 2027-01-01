<?php

declare(strict_types=1);

namespace Tests\Fixtures\MessageLineJobs;

use App\Engine\Docker\ShortLivedContainerRunner;

/**
 * Runs Git in a container of its own.
 */
final readonly class ShelfGitRunner
{
    public function __construct(private ShortLivedContainerRunner $containers) {}
}
