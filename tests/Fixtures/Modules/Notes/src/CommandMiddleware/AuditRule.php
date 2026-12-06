<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\CommandMiddleware;

use Tests\Fixtures\Modules\Notes\Support\AuditCommand;

/**
 * Writes an audit row for each command of Rules inside its transaction: a module watching another owner's commands.
 */
final readonly class AuditRule extends AuditCommand
{
    protected function stepLine(): string
    {
        return 'notes audits rules';
    }
}
