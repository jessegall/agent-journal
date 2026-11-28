<?php

declare(strict_types=1);

namespace App\Hosts\Commands\UpgradeIdleHost;

use App\Accounts\Enums\CommandEntry;
use App\Attributes\Commands\Entry;
use App\Support\Command;

/**
 * Places one signed upgrade to the published release on a host that runs no work, and answers the instruction's id;
 * a busy host is refused rather than stopped. Run by the journal itself for a problem repair (internal, not exported).
 *
 * @extends Command<string>
 */
#[Entry(CommandEntry::HostControl)]
final readonly class UpgradeIdleHostCommand extends Command
{
    public function __construct(
        public string $hostId,
        public string $release,
    ) {}
}
