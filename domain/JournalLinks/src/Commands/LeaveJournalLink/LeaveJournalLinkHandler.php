<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\LeaveJournalLink;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Jobs\ExchangeWithHost;
use Domain\JournalLinks\Models\JournalLink;
use Generator;

#[Handles(LeaveJournalLinkCommand::class)]
final readonly class LeaveJournalLinkHandler extends CommandHandler
{
    /**
     * Stops at once here. A guest notifies its host, and a guest of this journal gets it at its next request.
     *
     * @param  LeaveJournalLinkCommand  $command
     * @param  JournalLink  $link
     * @return Generator<mixed, ExchangeWithHost>
     */
    public function handle(LeaveJournalLinkCommand $command, JournalLink $link): Generator
    {
        if ($link->state->is(JournalLinkStatus::Ended)) {
            return;
        }

        $link->leave();

        if ($link->role->is(JournalLinkRole::Guest)) {
            yield new ExchangeWithHost($command->linkId);
        }
    }
}
