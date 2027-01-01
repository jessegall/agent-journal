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
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Domain\JournalLinks\Support\LinkFileDisk;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Marks a guest that sends nothing any more as away, closes a link nothing came over for a month, and leaves one whose
 * chat was deleted. It also clears away files whose message never came.
 */
#[RunEvery(1)]
#[Queue('long'), Connection('long')]
final class QuietLinkSweeper implements BusMessage, ShouldQueue
{
    /**
     * After how many seconds without a request a guest is away; it sends one every ten.
     */
    private const int QUIET_SECONDS = 60;

    /**
     * Looks at every link once; nothing in a journal that shares no chat.
     */
    public function handle(CommandBus $commands, LinkedJournalsCache $links, LinkFileDisk $held): void
    {
        if (! $links->isAnyLinked()) {
            return;
        }

        $held->dropOld();

        $this->leaveWithoutChat($commands);
        $this->markAway($commands);
        $this->endLost($commands);
    }

    /**
     * Leaves the links whose chat was deleted.
     */
    private function leaveWithoutChat(CommandBus $commands): void
    {
        foreach (JournalLink::query()->withoutChat()->pluck('id') as $linkId) {
            $commands->dispatch(new LeaveJournalLinkCommand($linkId));
        }
    }

    /**
     * Marks the guests that send nothing any more as away.
     */
    private function markAway(CommandBus $commands): void
    {
        $quiet = JournalLink::query()
            ->openAs(JournalLinkRole::Host)
            ->withoutContactSince(JournalLinkStatus::Active, now()->subSeconds(self::QUIET_SECONDS));

        foreach ($quiet->pluck('id') as $linkId) {
            $commands->dispatch(new MarkLinkAwayCommand($linkId));
        }
    }

    /**
     * Closes the links nothing came over for a month.
     */
    private function endLost(CommandBus $commands): void
    {
        $lost = JournalLink::query()
            ->notEnded()
            ->withoutContactSince(JournalLinkStatus::Away, now()->subDays(JournalLink::QUIET_DAYS));

        foreach ($lost->pluck('id') as $linkId) {
            $commands->dispatch(new EndJournalLinkCommand($linkId, LinkEnding::Quiet));
        }
    }
}
