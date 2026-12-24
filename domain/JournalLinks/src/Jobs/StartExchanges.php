<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Plans, each minute, when every host of this journal is asked in it. Each minute stands alone, so a worker that was
 * lost never stops the line.
 */
#[RunEvery(1)]
final class StartExchanges implements BusMessage, ShouldQueue
{
    /**
     * Plans the questions; nothing in a journal that shares no chat.
     */
    public function handle(LinkedJournalsCache $links, Queue $queue): void
    {
        if (! $links->isAnyLinked()) {
            return;
        }

        foreach (JournalLink::query()->openAs(JournalLinkRole::Guest)->get() as $link) {
            foreach ($link->triesIn(now()) as $seconds) {
                $queue->later($seconds, new ExchangeWithHost($link->id));
            }
        }
    }
}
