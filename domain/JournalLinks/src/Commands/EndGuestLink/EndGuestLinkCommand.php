<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndGuestLink;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\JournalLinks\Models\GuestLink;

/**
 * Ends all access a guest link gives, joined or still waiting.
 *
 * @extends Command<bool>
 */
#[Atomic]
#[PageCommand]
#[Policy(GuestLink::class, Authorize::Delete)]
final readonly class EndGuestLinkCommand extends Command
{
    public function __construct(
        #[Target(GuestLink::class)]
        public string $linkId,
    ) {}
}
