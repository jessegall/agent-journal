<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\EndJournalLink;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Closes a link for good and erases its key: the other journal closed it, was away too long or got the notice that it
 * was left.
 *
 * @extends JournalLinkCommand<JournalLink>
 */
#[Atomic]
#[InternalCommand]
final readonly class EndJournalLinkCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public LinkEnding $why = LinkEnding::There,
    ) {}
}
