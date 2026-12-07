<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordShareAudit;

use App\Sharing\Enums\ShareAuditType;
use App\Sharing\SharingCommand;

/**
 * Records one sharing change of the dispatching actor in the share audit; only the sharing actions that make such a
 * change run it.
 *
 * @extends SharingCommand<null>
 */
final readonly class RecordShareAuditCommand extends SharingCommand
{
    public function __construct(public ShareAuditType $type, public string|null $reasonCode = null) {}
}
