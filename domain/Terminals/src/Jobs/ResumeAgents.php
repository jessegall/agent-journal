<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use Domain\Core\Agents\Contracts\Notices;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AssignmentReader;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Delay;
use Illuminate\Support\LazyCollection;

/**
 * Has the child agents of an agent go on whose turn was cut off as the terminal of that agent closed, now that it is
 * open again. It waits a moment, as their programs end only after they saw that the terminal was gone.
 */
#[Delay(self::DELAY_SECONDS)]
final readonly class ResumeAgents implements Job, ShouldQueue
{
    private const int DELAY_SECONDS = 15;

    /**
     * How long after its end a turn still goes on: the time of an update or a restart of the machine.
     */
    private const int MOST_MINUTES = 60;

    private const int BATCH_SIZE = 100;

    public function __construct(public string $parentActorId) {}

    /**
     * Gives each of them the notice that its turn was cut off, which starts its program again.
     */
    public function handle(
        AssignmentReader $assignments,
        TerminalAgentRunner $runner,
        Notices $notices,
    ): void
    {
        $text = __('terminals.started_agent.cut_off');

        foreach ($this->cutOffChats()->chunk(self::BATCH_SIZE) as $chats) {
            $actorIds = $chats->pluck('agent_actor_id')->unique()->values()->all();
            $inboxes = $assignments->standingInboxesOf($actorIds);

            foreach ($chats as $chat) {
                $inbox = Option::fromArraysValue($inboxes, $chat->agent_actor_id);

                if ($inbox->select($chat->inbox_id)->isEmpty()) {
                    continue;
                }

                $notice = $notices->text($chat->agent_actor_id, $chat->inbox_id, $text);

                $runner->deliverText($notice);
            }
        }
    }

    /**
     * The chats of the child agents that ended lately in the middle of a turn nobody stopped.
     *
     * @return LazyCollection<int, TerminalChat>
     */
    private function cutOffChats(): LazyCollection
    {
        return TerminalChat::query()
            ->ofChildrenOf($this->parentActorId)
            ->offlineAfter(now()->subMinutes(self::MOST_MINUTES))
            ->with('driverRun')
            ->inPartsById()
            ->filter(static fn (TerminalChat $chat): bool => $chat->driverRun->hasUnfinishedTurn());
    }
}
