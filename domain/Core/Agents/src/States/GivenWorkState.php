<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Generator;
use Override;

/**
 * Keeps a journal child agent's assignment open on its stack: the brief and its parent's newest message, which it
 * reminds the child agent of at each start of a turn in the assignment's inbox, until a reply covers that message or
 * the parent withdraws the work.
 */
#[State(Actor::class, 'agents.given_work', uniqueBy: new Some(['inboxId']))]
final class GivenWorkState extends ActorState implements ReplyOwingState
{
    use EndsWhenReplied;

    /**
     * The inbox of the assignment.
     */
    public string $inboxId;

    /**
     * The actor of the parent that gave the work.
     */
    public string $parentActorId;

    /**
     * The parent's brief, the first message of the inbox.
     */
    public string $briefId;

    /**
     * The parent's newest message, which a reply has to cover.
     */
    public string $owedMessageId;

    /**
     * The newest message's number in the inbox.
     */
    public int $owedMessageNumber = 0;

    /**
     * Whether the assignment is answered or cancelled.
     */
    public bool $isDone = false;

    public function __construct(private readonly DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self && $incoming->owedMessageNumber > $this->owedMessageNumber) {
            $this->owedMessageId = $incoming->owedMessageId;
            $this->owedMessageNumber = $incoming->owedMessageNumber;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    // ----------[ Hooks ]----------

    /**
     * Keeps the child agent working until it reported to its parent: its stop passes when its closing words become the
     * report, or as a pause while one of its own child agents still works. A command it waits for lets it stop before
     * this.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $run = $this->openRunInInbox();
        $words = trim((string) $call->closingWords());

        if (! $this->owesReport($words, $run)) {
            return;
        }

        yield StateResponse::deny(__('agents.prompts.report_before_stop', [
            'inbox' => $this->inboxId,
            'message' => $this->owedMessageId,
        ]));
    }

    // ----------[ Events ]----------

    /**
     * Ends the assignment when the parent agent was deleted, so no reminder or answer is owed to it any more.
     *
     * @param  AgentDeleted  $event
     * @return list<never>
     */
    #[ForActor('childActorIds')]
    public function onAgentDeleted(AgentDeleted $event): array
    {
        if ($event->actorId === $this->parentActorId) {
            $this->isDone = true;
        }

        return [];
    }

    /**
     * Ends the assignment when the parent deleted its brief, and goes back to the brief when it deleted a later message.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        if ($event->messageId === $this->briefId) {
            $this->isDone = true;
        } elseif ($event->messageId === $this->owedMessageId) {
            $this->owedMessageId = $this->briefId;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the child agent closed with words, at this stop or at one the journal refused before.
     *
     * @param  string  $words
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private function hasClosingWords(string $words, Option $run = new None()): bool
    {
        return Option::fromValue($words)->isDefined()
            || $run->flatMap($this->wordsOfRefusedStop(...))->isDefined();
    }

    /**
     * What the child agent wrote at a stop the journal refused before, in the run.
     *
     * @param  DriverRunContract  $run
     * @return Option<string>
     */
    private function wordsOfRefusedStop(DriverRunContract $run): Option
    {
        return $this->runs->wordsOfRefusedStop($run->origin())->filter(
            static fn (string $words): bool => Option::fromValue(trim($words))->isDefined(),
        );
    }

    /**
     * Whether a child agent the child agent started still runs.
     */
    private function hasWorkingChild(): bool
    {
        return Agent::query()
            ->below($this->actorId)
            ->pluck('actor_id')
            ->contains(fn (string $actorId): bool => $this->runs->exists(DriverRunFilters::byActors($actorId)->open()));
    }

    /**
     * Whether the agent has work left it wrote no closing words on, with no child agent of its own still at work for
     * it.
     *
     * @param  string  $words  the words it ends its turn with
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private function owesReport(string $words, Option $run = new None()): bool
    {
        return $this->isAtWork($run) && ! $this->hasClosingWords($words, $run) && ! $this->hasWorkingChild();
    }

    /**
     * Whether the agent took the work, has not ended it, and is in a turn for it.
     *
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private function isAtWork(Option $run = new None()): bool
    {
        return ! $this->isDone && $this->isTaken && $run->isDefined();
    }

    /**
     * The child agent's open run, while that is a turn in the assignment's inbox.
     *
     * @return Option<DriverRunContract>
     */
    private function openRunInInbox(): Option
    {
        $filters = DriverRunFilters::byActors($this->actorId)->open();

        return $this->runs->findFirst($filters)->filter($this->isInInbox(...));
    }

    /**
     * Whether the run is a turn in the assignment's inbox.
     */
    private function isInInbox(DriverRunContract $run): bool
    {
        return $run->subject === InboxSubject::of($this->inboxId);
    }

    /**
     * The message the agent owes an answer.
     */
    private function owedMessageId(): string
    {
        return $this->owedMessageId;
    }

    /**
     * Whether an answer on purpose to that message is the answer the agent owes: only one to the newest message is.
     */
    private function isAnsweredWith(string $messageId): bool
    {
        return $this->isOwedMessage($messageId);
    }
}
