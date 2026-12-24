<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\RecordLinkChange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalLink;

#[Handles(RecordLinkChangeCommand::class)]
final readonly class RecordLinkChangeHandler extends CommandHandler
{
    /**
     * Keeps the change, unless the link ended meanwhile.
     */
    public function handle(RecordLinkChangeCommand $command, JournalLink $link): JournalLink
    {
        if (! $link->hasEnded()) {
            $link->noteChange($command->change);
        }

        return $link;
    }
}
