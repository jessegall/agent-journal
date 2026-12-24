<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordLinkChange;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Keeps a change of a message here for the other journal.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class RecordLinkChangeCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public NewLinkChange $change,
    ) {}
}
