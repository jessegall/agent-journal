<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordShareAudit;

use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Models\ShareAudit;

final readonly class RecordShareAuditHandler extends SharingCommandHandler
{
    public function handle(RecordShareAuditCommand $command): void
    {
        ShareAudit::create(null, $command->type, $command->dispatchedBy(), $command->reasonCode);
    }
}
