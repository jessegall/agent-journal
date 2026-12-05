<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordShareAudit;

use App\Bus\Command;
use App\Sharing\Enums\ShareAuditType;

/**
 * Records one sharing change of the dispatching actor in the share audit; only the sharing actions that make such a
 * change run it.
 *
 * @extends Command<null>
 */
final readonly class RecordShareAuditCommand extends Command
{
    public function __construct(public ShareAuditType $type, public string|null $reasonCode) {}
}
