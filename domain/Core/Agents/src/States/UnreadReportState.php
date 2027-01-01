<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\ReportDueEvent;
use Domain\Core\Agents\Contracts\ReportReadEvent;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\RefusesStopForRequiredGoal;
use Domain\Core\Agents\States\Contracts\RequiredGoal;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Generator;
use Override;

/**
 * Holds an agent to a report a child agent handed in until it was given every line of it.
 */
#[State(Actor::class, 'agents.unread_report', uniqueBy: new Some(['messageId']))]
final class UnreadReportState extends ActorState implements RequiredGoal
{
    use ForgetsLeftInboxes;
    use RefusesStopForRequiredGoal;

    /**
     * The message that names the report.
     */
    public string $messageId;

    /**
     * The inbox of that message.
     */
    public string $inboxId;

    /**
     * The id of the report.
     */
    public string $reportId;

    /**
     * The sentence that says which tool reads the report.
     */
    public string $howToRead;

    /**
     * The last line of each part not read yet, by its first.
     *
     * @var array<int, int>
     */
    public array $unread = [];

    /**
     * Whether the report came during a turn, so the tools before reading it count.
     */
    public bool $isCounted = false;

    public function __construct(
        private readonly RequiredGoals $required,
        private readonly RequiredGoalWriter $writer,
        private readonly OutsideHoldReader $holds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requiredGoals(Option $stop = new None()): array
    {
        if ($this->unread === [] || $this->holds->keepsNews($this->actorId)) {
            return [];
        }

        return [
            new RequiredGoalItem(
                $this->inboxId,
                $this->messageId,
                RequiredAction::Read,
                isCounted: $this->isCounted,
                howToRead: new Some($this->howToRead),
            ),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->unread = $incoming->unread;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->unread === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps the agent working while this report leads.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isFinished()) {
            return;
        }

        yield from $this->refuseStopFor($this->required, $this->writer, $this->inboxId, $this->messageId, $call);
    }

    // ----------[ Events ]----------

    /**
     * Takes off the lines the agent was given.
     *
     * @param  ReportReadEvent  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('readerId')]
    public function onReportRead(ReportReadEvent $event): Generator
    {
        if ($event->readerId !== $this->actorId || $event->reportId !== $this->reportId) {
            return;
        }

        $this->unread = self::without($this->unread, $event);

        if ($this->isFinished()) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Lets go of a report that is to be read no more.
     *
     * @param  ReportDueEvent  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('readerActorIds')]
    public function onReportDue(ReportDueEvent $event): Generator
    {
        if ($event->reportId !== $this->reportId || $event->lineCount > 0) {
            return;
        }

        $this->unread = [];

        yield new RequiredGoalsChanged($this->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * The parts without the lines that were read.
     *
     * @param  array<int, int>  $parts
     * @param  ReportReadEvent  $read
     * @return array<int, int>
     */
    private static function without(array $parts, ReportReadEvent $read): array
    {
        $left = [];

        foreach ($parts as $first => $last) {
            if ($read->toLine < $first || $read->fromLine > $last) {
                $left[$first] = $last;

                continue;
            }

            if ($read->fromLine > $first) {
                $left[$first] = $read->fromLine - 1;
            }

            if ($read->toLine < $last) {
                $left[$read->toLine + 1] = $last;
            }
        }

        return $left;
    }

    /**
     * Lets go of a report in an inbox the agent is no longer in.
     */
    private function forgetInbox(string $inboxId): void
    {
        if ($inboxId === $this->inboxId) {
            $this->unread = [];
        }
    }
}
