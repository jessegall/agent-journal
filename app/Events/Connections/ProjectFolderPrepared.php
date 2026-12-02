<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Navigation\Contracts\ClientUpdate;
use DateTimeImmutable;

/**
 * A project's exported folder was prepared and verified, so agents may work in it.
 */
final readonly class ProjectFolderPrepared implements ClientUpdate, ConnectionEvent
{
    public function __construct(
        public string $projectId,
        public DateTimeImmutable $occurredAt,
    ) {}
}
