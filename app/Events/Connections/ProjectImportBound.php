<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\ProjectImportEvent;

/**
 * An import was bound to the account and instance it reads through, after the binding was saved.
 */
final readonly class ProjectImportBound implements ConnectionEvent, ProjectImportEvent
{
    public function __construct(public string $importId, public string $accountId) {}
}
