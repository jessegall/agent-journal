<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\CommandMiddleware;

use Tests\Fixtures\Modules\Notes\Support\AuditCommand;

/**
 * Writes an audit row for each command of Notes inside its transaction.
 */
final readonly class AuditNote extends AuditCommand
{
    protected function stepLine(): string
    {
        return 'notes inside';
    }
}
