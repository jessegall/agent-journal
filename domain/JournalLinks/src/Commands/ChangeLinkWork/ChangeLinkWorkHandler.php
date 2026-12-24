<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ChangeLinkWork;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Data\ChangeLinkWorkData;
use Domain\JournalLinks\Models\JournalLink;

#[Handles(ChangeLinkWorkCommand::class)]
final readonly class ChangeLinkWorkHandler extends CommandHandler
{
    /**
     * Keeps the choice, which holds from the agent's next tool on.
     */
    public function handle(JournalLink $link, ChangeLinkWorkData $data): void
    {
        $link->letAgentsWork($data->mayWork);
    }
}
