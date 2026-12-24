<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\LeaveJournalLink;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Stops sharing a chat with another journal. Both sides keep what they have.
 *
 * @extends JournalLinkCommand<JournalLink>
 */
#[Atomic]
#[InternalCommand]
final readonly class LeaveJournalLinkCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
    ) {}
}
