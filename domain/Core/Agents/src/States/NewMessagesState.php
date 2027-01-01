<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HookRoom;
use App\Engine\States\OnDelivery;
use App\Engine\Triggers\Events\WordsShown;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Dto\MessageBatch;
use Domain\Core\Agents\Messages\MessageRoom;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ShownWordsReader;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Override;

/**
 * The messages of one inbox that came in while the agent works, until it was given them or its run ends. When it gets
 * them depends on the state that extends this one.
 */
abstract class NewMessagesState extends ActorState
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * The inbox of the messages.
     */
    public string $inboxId;

    /**
     * The number of each message the agent has not been given yet, by the message's id.
     *
     * @var array<string, int>
     */
    public array $numbers = [];

    public function __construct(
        protected readonly InboxesApi $inboxes,
        private readonly MessageTextWriter $writer,
        private readonly ActorResolver $actors,
        private readonly ShownWordsReader $shownWords,
        private readonly OutsideHoldReader $holds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->numbers += $incoming->numbers;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->numbers === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the messages with the tool it just finished.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        foreach ($this->written($call->room) as $written) {
            yield new ContextLine(self::textAfter($this->toolHeading(), $written));
            yield new OnDelivery(fn (): Generator => $this->handOver($written->versions));
        }
    }

    // ----------[ Events ]----------

    /**
     * Lets go of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        unset($this->numbers[$event->messageId]);

        return [];
    }

    /**
     * Lets go of every message once the agent's run ended; a message it did not read waits for its next turn.
     *
     * @param  DriverRunEnded  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onDriverRunEnded(DriverRunEnded $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->numbers = [];
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * What stands above the messages that come with a tool.
     */
    abstract protected function toolHeading(): string;

    /**
     * Lets go of the messages the agent was given with a tool and records what follows from that.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, object>
     */
    abstract protected function handOver(array $versions): Generator;

    /**
     * Lets go of every message of the inbox when this state is about it.
     */
    private function forgetInbox(string $inboxId): void
    {
        if ($inboxId === $this->inboxId) {
            $this->numbers = [];
        }
    }

    /**
     * The messages the agent has not read yet that are still there, oldest first; none once it left the inbox. On a busy
     * machine a message can be read before it is put in this state, and no later reading would take it out again.
     *
     * @return list<string>
     */
    protected function pendingIds(): array
    {
        $numbers = $this->numbers;

        asort($numbers);

        $messageIds = array_map(strval(...), array_keys($numbers));
        $reader = $this->actors->actorOf($this->actorId);
        $filters = MessageFilters::inInbox($this->inboxId)->forActor($reader)->unreadBy($reader)->only($messageIds);

        return $this->inboxes->findMessages($filters, new Ids());
    }

    /**
     * The messages that wait as the agent reads them, as many as fit in what is left of the answer; none when nothing
     * waits or fits.
     *
     * @param  HookRoom  $room
     * @return Option<MessageBatch>
     */
    protected function written(HookRoom $room): Option
    {
        // Nothing else enters a turn on words from outside: it waits for the next one.
        $messageIds = $this->holds->isInOutsideTurn($this->actorId) ? [] : $this->pendingIds();

        if ($messageIds === []) {
            return new None();
        }

        $reader = $this->actors->actorOf($this->actorId);

        $limits = new MessageRoom($room);
        $written = $this->writer->textsOf($this->inboxId, $messageIds, $reader, new Some($limits));

        return Option::when($written->versions !== [], $written);
    }

    /**
     * The messages after their opening line.
     */
    protected static function textAfter(string $opening, MessageBatch $written): string
    {
        return implode("\n\n", [$opening, $written->text]);
    }

    /**
     * Says that the agent was shown the words of the messages beside a tool or at a stop.
     *
     * @param  array<string, int>  $versions
     * @return list<WordsShown>
     */
    protected function shown(array $versions): array
    {
        $room = new Some(new MessageRoom());

        return $this->shownWords->shownTo($this->actorId, array_map(strval(...), array_keys($versions)), $room);
    }

    /**
     * Records that the agent read the messages it was given.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, ReadShownMessagesCommand>
     */
    protected function read(array $versions): Generator
    {
        yield new ReadShownMessagesCommand([$this->inboxId], $versions);
    }

    /**
     * Lets go of a message the agent read.
     */
    private function forgetMessage(string $messageId): void
    {
        unset($this->numbers[$messageId]);
    }
}
