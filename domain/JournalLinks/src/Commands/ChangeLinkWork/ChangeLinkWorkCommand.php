<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChangeLinkWork;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\JournalLinks\Commands\JournalLinkCommand;
use Domain\JournalLinks\Data\ChangeLinkWorkData;
use Domain\JournalLinks\Models\JournalLink;

/**
 * Lets the agents here work for what is requested in a chat with another journal, or only talk there. Only a user does
 * it.
 *
 * @extends JournalLinkCommand<null>
 */
#[PageCommand]
#[Policy(JournalLink::class, Authorize::Update)]
final readonly class ChangeLinkWorkCommand extends JournalLinkCommand
{
    public function __construct(
        #[Target(JournalLink::class)]
        public string $linkId,
        public ChangeLinkWorkData $data,
    ) {}
}
