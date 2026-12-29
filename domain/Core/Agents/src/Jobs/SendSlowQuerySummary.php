<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Listeners\NoticeSlowQuery;
use Domain\Core\Agents\Support\JournalDeveloperReader;
use Illuminate\Contracts\Cache\Repository;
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
    public function handle(Repository $cache, JournalDeveloperReader $developers, CommandBus $commands): void
    {
        $hour = now()->startOfHour()->subHour();
        $key = NoticeSlowQuery::keyFor($hour);
        $count = (int) $cache->get($key, 0);

        if ($count === 0 || ! $cache->add("{$key}:sent", true, now()->addDay())) {
            return;
        }

        $text = trans_choice('agents.prompts.slow_query_summary', $count);
        $data = HoldAgentNoticeData::new('slow-query', $text);

        foreach ($developers->atWork() as $agent) {
            $commands->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));
        }
    }
}
