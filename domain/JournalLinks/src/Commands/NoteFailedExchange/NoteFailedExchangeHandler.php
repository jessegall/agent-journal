<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\NoteFailedExchange;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Models\JournalLink;

#[Handles(NoteFailedExchangeCommand::class)]
final readonly class NoteFailedExchangeHandler extends CommandHandler
{
    /**
     * Counts the try, unless the link ended meanwhile.
     */
    public function handle(JournalLink $link): JournalLink
    {
        if (! $link->hasEnded()) {
            $link->noteFailedTry();
        }

        return $link;
    }
}
