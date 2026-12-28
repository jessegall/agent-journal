<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\TurnQueue;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts a turn of an agent for work that is held for it, once it runs no other turn.
 */
#[Connection(TurnQueue::CONNECTION), Tries(1)]
final readonly class StartWithNotice implements BusMessage, ShouldQueue
{
    /**
     * How soon to try a notice again after its folder starts being prepared.
     */
    private const int RETRY_SECONDS = 5;

    public function __construct(public string $actorId, public string $inboxId, public string $source) {}

    /**
     * Runs the turn, unless the agent was given the work in the meantime or was stopped, as it then waits for the next
     * message. The work itself comes with the prompt.
     */
    public function handle(
        InboxTurnRunner $runner,
        TurnQueue $turns,
        KnownFrameReader $frames,
        ActorResolver $actors,
        DriverRunStore $runs,
        Factory $queues,
    ): void {
        if ($this->isStopped($runs)) {
            return;
        }

        $turns->run($this->actorId, $this, function () use ($runner, $frames, $actors, $queues): void {
            $states = $frames->statesLike($actors->actorOf($this->actorId), HeldNoticesState::class);

            if (array_any($states, $this->isHeldIn(...))) {
                $this->start($runner, $queues);
            }
        });
    }

    /**
     * Runs the turn, and retries when its folder or image is still being prepared.
     */
    private function start(InboxTurnRunner $runner, Factory $queues): void
    {
        if ($this->isAgentGone()) {
            return;
        }

        try {
            $settings = $runner->settingsOf($this->actorId, $this->inboxId);
        } catch (StartNotReady $refusal) {
            if ($refusal->secondsUntilReady()->isDefined()) {
                $queue = $queues->connection(TurnQueue::CONNECTION);

                $queue->later(self::RETRY_SECONDS, $this);
            }

            return;
        } catch (DomainRefusal) {
            return;
        }

        $runner->run($this->actorId, $this->inboxId, $settings, __('agents.prompts.news_waiting'), []);
    }

    /**
     * Whether someone stopped the agent's last turn in the inbox.
     */
    private function isStopped(DriverRunStore $runs): bool
    {
        $filters = DriverRunFilters::byActors($this->actorId)->forSubjects(InboxSubject::of($this->inboxId));

        return $runs->findFirst($filters)
            ->filter(static fn (DriverRunContract $run): bool => $run->isStopRequested)
            ->isDefined();
    }

    /**
     * Whether the state still holds the work.
     */
    private function isHeldIn(ActorState $state): bool
    {
        return $state instanceof HeldNoticesState && $state->holds($this->source);
    }

    /**
     * Whether the agent was deleted since the job was made.
     */
    private function isAgentGone(): bool
    {
        return Agent::query()->forActorId($this->actorId)->doesntExist();
    }
}
