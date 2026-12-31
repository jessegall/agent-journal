<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\HeldLine;
use App\Engine\States\WakeLine;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentDismissed;
use Domain\Core\Agents\Events\WorkProgressReported;
use Generator;
use Override;

/**
 * Warns a parent about each period when its child agent is inactive or stopped without reporting.
 */
#[State(AgentActorType::class, 'agents.silent_agents', uniqueBy: new Some([]))]
final class SilentAgentsState extends ActorState
{
    /**
     * The inactivity setting for a journal child agent that has yet to reply.
     */
    public const string SILENT_AFTER_MINUTES = 'agents.silent_after_minutes';

    /**
     * The activity timestamp in the last warning about each child agent, by agent id.
     *
     * @var array<string, int>
     */
    public array $lastNotice = [];

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->lastNotice === [];
    }

    /**
     * Whether the agent was warned of the child agent as it is since that moment.
     */
    public function hasWarnedOf(string $agentId, CarbonImmutable $changedAt): bool
    {
        return isset($this->lastNotice[$agentId]) && $this->lastNotice[$agentId] >= $changedAt->getTimestamp();
    }

    /**
     * Whether a warning of the child agent still stands.
     */
    public function hasNoticeOf(string $agentId): bool
    {
        return isset($this->lastNotice[$agentId]);
    }

    // ----------[ Events ]----------

    /**
     * Records and queues at most one warning for an observed period of inactivity.
     *
     * @param  WorkProgressReported  $event
     * @return Generator<mixed, HeldLine|WakeLine>
     */
    #[ForActor('parentActorId')]
    public function onWorkProgressReported(WorkProgressReported $event): Generator
    {
        if ($event->parentActorId !== $this->actorId) {
            return;
        }

        if ($event->status->is(WorkStatus::Finished)) {
            unset($this->lastNotice[$event->agentId]);

            return;
        }

        yield from $this->warnIfDue($event);
    }

    /**
     * Drops the warning history of a dismissed child agent.
     *
     * @param  AgentDismissed  $event
     * @return list<never>
     */
    #[ForActor('parentActorId')]
    public function onAgentDismissed(AgentDismissed $event): array
    {
        unset($this->lastNotice[$event->agentId]);

        return [];
    }

    /**
     * Drops the warning history of a deleted child agent.
     *
     * @param  AgentDeleted  $event
     * @return list<never>
     */
    #[ForActor('parentActorId')]
    public function onAgentDeleted(AgentDeleted $event): array
    {
        unset($this->lastNotice[$event->agentId]);

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Records the observed interval when a warning is due for the first time.
     *
     * @param  WorkProgressReported  $event
     * @return Generator<mixed, HeldLine|WakeLine>
     */
    private function warnIfDue(WorkProgressReported $event): Generator
    {
        if ($this->hasWarnedOf($event->agentId, $event->changedAt)) {
            return;
        }

        foreach ($this->warningsFor($event) as $text) {
            $this->lastNotice[$event->agentId] = $event->changedAt->getTimestamp();

            yield $this->warning($event, $text);
        }
    }

    /**
     * The warning for an overdue or interrupted assignment, if one is due.
     *
     * @param  WorkProgressReported  $event
     * @return Generator<mixed, string>
     */
    private function warningsFor(WorkProgressReported $event): Generator
    {
        $words = [
            'name' => $event->name,
            'inbox' => $event->inboxId,
        ];

        if ($event->status->isOneOf(WorkStatus::Stopped, WorkStatus::Interrupted)) {
            yield __('agents.prompts.started_agent_stopped_wordless', $words);

            return;
        }

        $minutes = $this->settings->numberOf(self::SILENT_AFTER_MINUTES);
        $cutoff = now()->subMinutes($minutes);

        if (
            $event->status->isOneOf(WorkStatus::Starting, WorkStatus::Running)
            && $event->changedAt->isBefore($cutoff)
        ) {
            yield __('agents.prompts.started_agent_silent', [
                ...$words,
                'minutes' => $minutes,
            ]);
        }
    }

    /**
     * The warning as a line for the parent, with the inbox it is about: one of a stopped child agent also starts a
     * parent that does nothing, one of a silent child agent waits for its next step.
     *
     * @param  WorkProgressReported  $event
     * @param  string  $text
     * @return HeldLine|WakeLine
     */
    private function warning(WorkProgressReported $event, string $text): HeldLine|WakeLine
    {
        $stamp = $event->changedAt->getTimestamp();
        $source = "agent-silence:{$event->agentId}:{$stamp}";

        if ($event->status->isOneOf(WorkStatus::Stopped, WorkStatus::Interrupted)) {
            return new WakeLine($source, $text, new Some($event->inboxId));
        }

        return new HeldLine($source, $text, new Some($event->inboxId));
    }
}
