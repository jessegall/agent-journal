<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteFailedExchange;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Keeps that the other journal could not be reached.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class NoteFailedExchangeCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
    ) {}
}
