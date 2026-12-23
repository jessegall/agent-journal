<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Shell\ProcessQueue;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Generator;
use Override;

/**
 * Warns a main agent that its agents wait long in line for a place to run a process, and again only once that wait has
 * doubled. It leaves once the line is gone, so a next line is a new one.
 */
#[State(AgentActorType::class, 'agents.process_line', uniqueBy: new Some([]))]
final class ProcessLineState extends ActorState
{
    /**
     * The minutes without news of the line after which it is gone; it is measured every minute.
     */
    private const int GONE_AFTER_MINUTES = 3;

    /**
     * The minutes the agents had waited together when the main agent was last warned; zero before the first warning.
     */
    public int $warnedMinutes = 0;

    /**
     * When the line was last measured.
     */
    public string $measuredAt;

    public function __construct(private readonly Settings $settings) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        $goneAt = CarbonImmutable::parse($this->measuredAt)->addMinutes(self::GONE_AFTER_MINUTES);

        return CarbonImmutable::now()->isAfter($goneAt);
    }

    // ----------[ Events ]----------

    /**
     * Warns the agent once its agents waited long enough together, and starts it for that when it is idle.
     *
     * @param  AgentsWaitedInLine  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    #[ForActor('actorId')]
    public function onAgentsWaitedInLine(AgentsWaitedInLine $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $this->measuredAt = CarbonImmutable::now()->toIso8601String();

        $first = max(1, $this->settings->numberOf(ProcessQueue::WARN_AFTER_MINUTES));

        if ($event->minutes < max($first, 2 * $this->warnedMinutes)) {
            return;
        }

        $this->warnedMinutes = $event->minutes;

        yield new ReplyToNotice($this->actorId, $event->inboxId, $event->warning);
    }
}
