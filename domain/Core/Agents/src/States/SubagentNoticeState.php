<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\SubagentDismissed;
use Domain\Core\Agents\Events\SubagentProgressReported;
use Generator;
use Override;

/**
 * Warns a parent about each period when its subagent is inactive or stopped without reporting.
 */
#[State(AgentActorType::class, 'agents.subagent_notice', uniqueBy: new Some([]))]
final class SubagentNoticeState extends ActorState
{
    /**
     * The inactivity setting for a journal subagent that has yet to reply.
     */
    public const string SILENT_AFTER_MINUTES = 'agents.silent_after_minutes';

    /**
     * The activity timestamp in the last warning about each subagent, by agent id.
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

    // ----------[ Events ]----------

    /**
     * Records and queues at most one warning for an observed period of inactivity.
     *
     * @param  SubagentProgressReported  $event
     * @return Generator<mixed, AtomicCommandBatch>
     */
    #[ForActor('parentActorId')]
    public function onSubagentProgressReported(SubagentProgressReported $event): Generator
    {
        if ($event->parentActorId !== $this->actorId) {
            return;
        }

        if ($event->status->is(SubagentStatus::Finished)) {
            unset($this->lastNotice[$event->agentId]);

            return;
        }

        yield from $this->warnIfDue($event);
    }

    /**
     * Drops the warning history of a dismissed subagent.
     *
     * @param  SubagentDismissed  $event
     * @return list<never>
     */
    #[ForActor('parentActorId')]
    public function onSubagentDismissed(SubagentDismissed $event): array
    {
        unset($this->lastNotice[$event->agentId]);

        return [];
    }

    /**
     * Drops the warning history of a deleted subagent.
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
     * @param  SubagentProgressReported  $event
     * @return Generator<mixed, AtomicCommandBatch>
     */
    private function warnIfDue(SubagentProgressReported $event): Generator
    {
        $stamp = $event->changedAt->getTimestamp();

        if (isset($this->lastNotice[$event->agentId]) && $this->lastNotice[$event->agentId] >= $stamp) {
            return;
        }

        foreach ($this->warningsFor($event) as $text) {
            $this->lastNotice[$event->agentId] = $stamp;

            yield new AtomicCommandBatch($this->holdWarning($event, $text));
        }
    }

    /**
     * The warning for an overdue or interrupted assignment, if one is due.
     *
     * @param  SubagentProgressReported  $event
     * @return Generator<mixed, string>
     */
    private function warningsFor(SubagentProgressReported $event): Generator
    {
        $words = [
            'name' => $event->name,
            'inbox' => $event->inboxId,
        ];

        if ($event->status->isOneOf(SubagentStatus::Stopped, SubagentStatus::Interrupted)) {
            yield __('agents.prompts.subagent_stopped_unreported', $words);

            return;
        }

        $minutes = $this->settings->numberOf(self::SILENT_AFTER_MINUTES);
        $cutoff = now()->subMinutes($minutes);

        if (
            $event->status->isOneOf(SubagentStatus::Starting, SubagentStatus::Running)
            && $event->changedAt->isBefore($cutoff)
        ) {
            yield __('agents.prompts.subagent_silent', [
                ...$words,
                'minutes' => $minutes,
            ]);
        }
    }

    /**
     * Queues the warning and preserves the inbox association for delivery.
     *
     * @param  SubagentProgressReported  $event
     * @param  string  $text
     * @return Generator<int, HoldAgentNoticeCommand>
     */
    private function holdWarning(SubagentProgressReported $event, string $text): Generator
    {
        $stamp = $event->changedAt->getTimestamp();
        $source = "subagent-silence:{$event->agentId}:{$stamp}";
        $data = HoldAgentNoticeData::new($source, $text, $event->inboxId);

        yield new HoldAgentNoticeCommand($this->actorId, $data);
    }
}
