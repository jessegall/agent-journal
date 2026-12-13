<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxesApi;

/**
 * Gives a working agent the messages written in the inbox its turn is about, so its reply covers them. A message in
 * another inbox waits for a turn there.
 */
#[State(Actor::class, 'agents.messages', isRoot: true)]
final class MessagesRootState extends ActorState
{
    private const string WHILE_WORKING = 'A new message came in while you work. Take it into account from here on and cover it in your reply.';

    private const string AT_A_STOP = 'A new message came in. Work on it before you stop. The user gets what you just wrote, so do not repeat it.';

    /**
     * The inbox of each message written during the turn that the agent has not read yet, by the message's id.
     *
     * @var array<string, string>
     */
    public array $inboxIdsByMessage = [];

    public function __construct(
        private readonly DriverRunStore $runs,
        private readonly InboxesApi $inboxes,
        private readonly MessageTextWriter $writer,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the messages with the tool it just finished.
     *
     * @return iterable<ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): iterable
    {
        if ($this->inboxIdsByMessage === []) {
            return;
        }

        yield new ContextLine($this->textAfter(self::WHILE_WORKING));

        yield from $this->readMessages();
    }

    /**
     * Keeps the agent working on messages that came in after its last tool.
     *
     * @return iterable<StateResponse|ReadMessageCommand>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): iterable
    {
        if ($this->inboxIdsByMessage === []) {
            return;
        }

        yield StateResponse::deny($this->textAfter(self::AT_A_STOP));

        yield from $this->readMessages();
    }

    // ----------[ Events ]----------

    /**
     * Keeps a message another actor wrote in the inbox the agent's running turn is about.
     *
     * @return iterable<never>
     */
    public function onMessageCreated(MessageCreated $event): iterable
    {
        if ($this->isForRunningTurn($event)) {
            $this->inboxIdsByMessage[$event->messageId] = $event->inboxId;
        }

        return [];
    }

    /**
     * Lets go of a message the agent read.
     *
     * @return iterable<never>
     */
    public function onMessageRead(MessageRead $event): iterable
    {
        if ($this->isSelfRead($event)) {
            unset($this->inboxIdsByMessage[$event->messageId]);
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether another actor wrote the message in the inbox the agent's running turn is about.
     */
    private function isForRunningTurn(MessageCreated $event): bool
    {
        return $event->writerId !== $this->actorId && $this->worksIn($event->inboxId);
    }

    /**
     * Whether the agent itself read the message.
     */
    private function isSelfRead(MessageRead $event): bool
    {
        return $event->readerId === $this->actorId;
    }

    /**
     * Whether the agent runs a turn about the inbox now.
     */
    private function worksIn(string $inboxId): bool
    {
        $subject = InboxSubject::of($inboxId);
        $run = $this->runs->openRunOfActor($this->actorId);

        return $run->filter(static fn (DriverRun $open): bool => $open->subject === $subject)->isDefined();
    }

    /**
     * The messages as the agent reads them, oldest first, after what it has to do with them.
     */
    private function textAfter(string $opening): string
    {
        $texts = [];

        foreach ($this->inboxIdsByMessage as $messageId => $inboxId) {
            $message = $this->inboxes->messageOf($inboxId, $messageId);

            $texts[] = $this->writer->textOf($message);
        }

        return implode("\n\n", [$opening, ...$texts]);
    }

    /**
     * Records the agent as the reader of each message, so none of them starts a turn.
     *
     * @return iterable<ReadMessageCommand>
     */
    private function readMessages(): iterable
    {
        foreach ($this->inboxIdsByMessage as $messageId => $inboxId) {
            yield new ReadMessageCommand($inboxId, $messageId);
        }
    }
}
