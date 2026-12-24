<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\MarkLinkAway;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Keeps that there is no contact with the other journal of a link any more.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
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
