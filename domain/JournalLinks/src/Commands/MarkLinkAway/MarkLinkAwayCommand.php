<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\MarkLinkAway;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Keeps that the other journal of a link is not heard any more.
 *
 * @extends JournalLinkCommand<JournalLink>
 */
#[Atomic]
#[InternalCommand]
final readonly class MarkLinkAwayCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
    ) {}
}
