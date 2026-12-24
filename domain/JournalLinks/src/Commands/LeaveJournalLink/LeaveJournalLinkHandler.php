<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\LeaveJournalLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Models\JournalLink;
use Generator;

#[Handles(LeaveJournalLinkCommand::class)]
final readonly class LeaveJournalLinkHandler extends CommandHandler
{
    /**
     * Stops at once here. A guest tells its host, and a guest of this journal hears it when it asks again.
     *
     * @param  JournalLink  $link
     * @return Generator<mixed, ExchangeWithHost>
     */
    public function handle(JournalLink $link): Generator
    {
        if ($link->state->is(JournalLinkState::Ended)) {
            return;
        }

        $link->leave();

        if ($link->role->is(JournalLinkRole::Guest)) {
            yield new ExchangeWithHost($link->id);
        }
    }
}
