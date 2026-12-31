<?php

declare(strict_types=1);

namespace Tests\Mcp\Fixtures;

use App\Engine\Data\CommandData;

/**
 * A Data with ids under the name of their record type and under a name ending in Id, beside plain words.
 */
final class ParcelData extends CommandData
{
    public function __construct(
        public readonly string $task,
        public readonly string $projectId,
        public readonly string $title,
    ) {}
}
