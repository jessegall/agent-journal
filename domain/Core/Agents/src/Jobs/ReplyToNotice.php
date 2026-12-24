<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Sessions\TurnQueue;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Agents\Turns\NoticeHandover;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts a new turn for an agent on a notice, in the inbox the notice is about.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class ReplyToNotice implements BusMessage, ShouldQueue
{
    public function __construct(public string $actorId, public string $inboxId, public string $notice) {}

    /**
     * Runs the agent's turn on the notice and writes its reply in the inbox, unless the agent was stopped, deleted or
     * moved to a place of its own while the turn waited in line.
     */
    public function handle(
        InboxTurnRunner $runner,
        TurnQueue $turns,
        CommandBus $commands,
        NoticeHandover $handover,
    ): void {
        $notice = TextNotice::of($this->actorId, $this->inboxId, $this->notice);

        if (! $handover->handOver($notice)) {
            $turns->run($this->actorId, $this, fn () => $this->reply($runner, $commands, $notice));
        }
    }

    /**
     * Runs the turn on the notice, unless the agent was deleted since; a turn its folder refuses writes only the
     * refusal. While commands of the agent keep it from starting, the notice is held: it comes with the turn that
     * starts once the last of them ended.
     */
    private function reply(InboxTurnRunner $runner, CommandBus $commands, TextNotice $notice): void
    {
        if (Agent::query()->forActorId($this->actorId)->doesntExist()) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (CommandsStillRunning) {
            $data = HoldAgentNoticeData::ofNotice($notice);

            $commands->dispatch(new HoldAgentNoticeCommand($notice->actorId(), $data));

            return;
        } catch (DomainRefusal $refusal) {
            $runner->refuse($this->actorId, $this->inboxId, $refusal);

            return;
        }

        $runner->run($this->actorId, $this->inboxId, $settings, $this->notice, []);
    }
}
