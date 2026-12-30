<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Core\Agents\Events\SlowQueriesSummed;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Support\JournalDeveloperReader;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Sends one notice for the slow-query kinds reported in the previous hour.
 */
#[RunEvery(15)]
final readonly class SendSlowQuerySummary implements BusMessage, ShouldQueue
{
    /**
     * Notifies developers when the preceding hour contains new kinds of expensive queries.
     */
    public function handle(Repository $cache, JournalDeveloperReader $developers, Dispatcher $events): void
    {
        $hour = now()->startOfHour()->subHour();
        $key = NoticeSlowQuery::keyFor($hour);
        $count = (int) $cache->get($key, 0);

        if ($count === 0 || ! $cache->add("{$key}:sent", true, now()->addDay())) {
            return;
        }

        $actorIds = $developers->atWork()->map(static fn (Actor $agent): string => $agent->actorId())->values()->all();

        if ($actorIds !== []) {
            $events->dispatch(new SlowQueriesSummed($actorIds, $count));
        }
    }
}
