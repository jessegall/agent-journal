<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Contracts\AssignmentReader;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Runners\TerminalAgentRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Queue\Attributes\Delay;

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

    public function __construct(public string $parentActorId) {}

    /**
     * Gives each of them the notice that its turn was cut off, which starts its program again.
     */
    public function handle(AssignmentReader $assignments, TerminalAgentRunner $runner): void
    {
        foreach ($this->cutOffChats() as $chat) {
            if ($assignments->standingWorkOf($chat->inbox_id, $chat->agent_actor_id)->isEmpty()) {
                continue;
            }

            $text = __('terminals.started_agent.cut_off');

            $runner->deliver(TextNotice::of($chat->agent_actor_id, $chat->inbox_id, $text));
        }
    }

    /**
     * The chats of the child agents that ended lately in the middle of a turn nobody stopped.
     *
     * @return Collection<int, TerminalChat>
     */
    private function cutOffChats(): Collection
    {
        return TerminalChat::query()
            ->ofChildrenOf($this->parentActorId)
            ->offlineAfter(now()->subMinutes(self::MOST_MINUTES))
            ->with('driverRun')
            ->get()
            ->filter(static fn (TerminalChat $chat): bool => $chat->driverRun->turn()->isUnfinished());
    }
}
