<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Commands\MarkLinkAway\MarkLinkAwayCommand;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkState;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\HeldFiles;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Marks a guest that asks nothing any more as away, closes a link nothing was heard on for a month, and leaves one whose
 * chat was deleted. It also clears away files whose message never came.
 */
#[RunEvery(1)]
final class CheckQuietLinks implements BusMessage, ShouldQueue
{
    /**
     * After how many seconds without a question a guest is away; it asks every ten.
     */
    private const int QUIET_SECONDS = 60;

    /**
     * After how many days away a link ends.
     */
    private const int ENDED_DAYS = 30;

    /**
     * Looks at every link once; nothing in a journal that shares no chat.
     */
    public function handle(CommandBus $commands, LinkedJournalsCache $links, HeldFiles $held): void
    {
        $held->dropOld();

        if (! $links->isAnyLinked()) {
            return;
        }

        foreach (JournalLink::query()->withoutChat()->pluck('id') as $linkId) {
            $commands->dispatch(new LeaveJournalLinkCommand($linkId));
        }

        $quiet = JournalLink::query()
            ->openAs(JournalLinkRole::Host)
            ->unheardSince(JournalLinkState::Active, now()->subSeconds(self::QUIET_SECONDS));

        foreach ($quiet->pluck('id') as $linkId) {
            $commands->dispatch(new MarkLinkAwayCommand($linkId));
        }

        $lost = JournalLink::query()
            ->notEnded()
            ->unheardSince(JournalLinkState::Away, now()->subDays(self::ENDED_DAYS));

        foreach ($lost->pluck('id') as $linkId) {
            $commands->dispatch(new EndJournalLinkCommand($linkId, LinkEnding::Quiet));
        }
    }
}
