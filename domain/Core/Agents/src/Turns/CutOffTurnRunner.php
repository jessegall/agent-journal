<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Exceptions\CommandsStillRunning;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\Commands\LeaveCutOffRun\LeaveCutOffRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Throwable;

/**
 * Starts the turn with which an agent goes on after its last one was cut off.
 */
final readonly class CutOffTurnRunner
{
    public function __construct(
        private InboxTurnRunner $runner,
        private AgentRunnerResolver $runners,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private MessageTextWriter $writer,
        private CommandBus $commands,
    ) {}

    /**
     * Has the agent go on in the inbox its turn was about. An agent that is gone, or that runs in a place of its own by
     * now, goes on without the journal.
     */
    public function goOn(DriverRunContract $run): void
    {
        $actorId = $run->actorId;

        $isJournals = Agent::query()->forActorId($actorId)->exists()
            && $this->runners->claimingRunnerOf($actorId)->isEmpty();

        foreach (InboxSubject::inboxIdOf($run->subject)->filter(static fn (): bool => $isJournals) as $inboxId) {
            $this->goOnIn($inboxId, $run);

            return;
        }

        $this->leave($run);
    }

    /**
     * Runs the turn in the inbox. While its folder, its image or a command of the agent keeps it from starting it is
     * tried again a minute later; when it cannot start at all, the chat says why.
     */
    private function goOnIn(string $inboxId, DriverRunContract $run): void
    {
        try {
            $this->start($inboxId, $run->actorId);
        } catch (CommandsStillRunning) {
            return;
        } catch (StartNotReady $refusal) {
            $this->runner->waitFor($run->actorId, $inboxId, $refusal);
        } catch (DomainRefusal $refusal) {
            $this->giveUp($inboxId, $run, $refusal);
        } catch (Throwable $error) {
            report($error);

            $this->giveUp($inboxId, $run, AgentRefused::turnBroken());
        }
    }

    /**
     * Starts the turn on the line that it was cut off, with the messages that wait: one that came in since, and one the
     * agent may not have got before it was cut off.
     */
    private function start(string $inboxId, string $actorId): void
    {
        $settings = $this->runner->settingsOf($actorId, $inboxId);
        $waitingIds = $this->waitingIds($inboxId, $actorId);
        $written = $this->writer->textsOf($inboxId, $waitingIds, $this->actors->actorOf($actorId));
        $line = __('agents.prompts.cut_off');

        $this->runner->run($actorId, $inboxId, $settings, trim("{$line}\n\n{$written->text}"), $written->versions, goesOn: true);
    }

    /**
     * Shows in the chat why the agent cannot go on, with the messages it did not get waiting for Resume.
     */
    private function giveUp(string $inboxId, DriverRunContract $run, DomainRefusal $refusal): void
    {
        $this->leave($run);

        $waitingIds = $this->waitingIds($inboxId, $run->actorId);

        if ($waitingIds === []) {
            $this->runner->refuse($run->actorId, $inboxId, $refusal);

            return;
        }

        $failure = StartFailureData::ofRefusal($refusal);

        $this->runner->keepWaiting($run->actorId, $inboxId, $waitingIds, $failure);
    }

    /**
     * Has nothing go on with the run any more.
     */
    private function leave(DriverRunContract $run): void
    {
        $this->commands->dispatch(new LeaveCutOffRunCommand($run->id));
    }

    /**
     * The messages that wait for the agent in the inbox, the oldest first.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @return list<string>
     */
    private function waitingIds(string $inboxId, string $actorId): array
    {
        $filters = MessageFilters::inInbox($inboxId)->waitingFor($this->actors->actorOf($actorId));

        return $this->inboxes->findMessages($filters, new Ids());
    }
}
