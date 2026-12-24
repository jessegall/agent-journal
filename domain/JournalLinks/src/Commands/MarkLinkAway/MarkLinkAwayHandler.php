<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\MarkLinkAway;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Models\JournalLink;

#[Handles(MarkLinkAwayCommand::class)]
final readonly class MarkLinkAwayHandler extends CommandHandler
{
    /**
     * Marks the link, unless there was contact again or it ended meanwhile.
     */
    public function handle(JournalLink $link): JournalLink
    {
        if ($link->state->is(JournalLinkStatus::Active)) {
            $link->markAway();
        }

        return $link;
    }
}
