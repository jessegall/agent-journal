<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Middleware;

use Tests\Fixtures\Modules\Notes\Support\AuditCommand;

/**
 * Writes an audit row for each command of Tasks inside its transaction: a module watching another owner's commands.
 */
final readonly class AuditTask extends AuditCommand
{
    protected function stepLine(): string
    {
        return 'notes audits tasks';
    }
}
