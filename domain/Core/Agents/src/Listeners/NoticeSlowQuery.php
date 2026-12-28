<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\RequestLog\Queries\Events\SlowQueryFound;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Support\JournalDeveloperReader;

/**
 * Notifies the agents that work on the code of the journal of each new kind of slow query.
 */
final readonly class NoticeSlowQuery
{
    public function __construct(private JournalDeveloperReader $developers, private CommandBus $commands) {}

    /**
     * Hands the query to each of them.
     */
    public function handle(SlowQueryFound $found): void
    {
        $text = self::promptOf($found);

        foreach ($this->developers->atWork() as $agent) {
            $data = HoldAgentNoticeData::new("slow-query:{$found->kind}", $text);

            $this->commands->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));
        }
    }

    /**
     * The query in words, and what to do about it.
     */
    private static function promptOf(SlowQueryFound $found): string
    {
        return __('agents.prompts.slow_query', [
            'milliseconds' => $found->milliseconds,
            'place' => $found->place,
            'sql' => $found->sql,
        ]);
    }
}
