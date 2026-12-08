<?php

declare(strict_types=1);

namespace App\Sharing\Commands\PruneShareAudit;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Sharing\SharingCommand;
use App\Sharing\Support\AuditPruning;

/**
 * The sharing supervisor removes, oldest first, at most 100 audit rows past their retention (a public read after 30
 * days, a step of a share's life 365 days after it ended), counting them on their share first, and says whether more
 * wait.
 *
 * @extends SharingCommand<AuditPruning>
 */
#[HandledBy(PruneShareAuditHandler::class)]
#[CommandEntryAttribute(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class PruneShareAuditCommand extends SharingCommand {}
