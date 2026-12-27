<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\LeaveJournalLink;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Stops sharing a chat with another journal. Both sides keep what they have.
 *
 * @extends JournalLinkCommand<JournalLink>
 */
#[Atomic]
#[PageCommand]
#[Policy(JournalLink::class, Authorize::Delete)]
final readonly class LeaveJournalLinkCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
    ) {}
}
