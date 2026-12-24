<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\FinishJoining;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Data\Contract\AcceptResponseData;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Resources\JournalLinkResource;

/**
 * Makes the chat here once the other journal let this one in. A link that has its chat already stays as it is.
 *
 * @extends JournalLinkCommand<JournalLinkResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class FinishJoiningCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public AcceptResponseData $data,
    ) {}
}
