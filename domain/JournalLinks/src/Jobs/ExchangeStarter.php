<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Plans, each minute, when every host of this journal gets a request in it. Each minute stands alone, so a worker that
 * was lost never stops the line.
 */
#[RunEvery(1)]
final class ExchangeStarter implements BusMessage, ShouldQueue
{
    /**
     * Plans the questions; nothing in a journal that shares no chat.
     */
    public function handle(LinkedJournalsCache $links, Factory $queues): void
    {
        if (! $links->isAnyLinked()) {
            return;
        }

        $jobs = [];

        foreach (JournalLink::query()->withHostToReach()->get() as $link) {
            foreach ($link->triesIn(now()) as $seconds) {
                $jobs[] = new ExchangeWithHost($link->id)->delay($seconds);
            }
        }

        if ($jobs !== []) {
            $queues->connection($jobs[0]->connection)->bulk($jobs);
        }
    }
}
