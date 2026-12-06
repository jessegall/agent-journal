<?php

declare(strict_types=1);

namespace App\Messages\Commands\SendMessage;

use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Drivers\DriverKey;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\RequestMessageAttention\RequestMessageAttentionCommand;
use App\Messages\Contracts\MessageSender;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Generator;
use PhpOption\Option;

/**
 * Sends the message as the actor in hand, who must be attached to the inbox unless it is the journal itself; a target
 * must be a message of the same inbox. Waiting readers receive the fact before they are asked for attention.
 */
final readonly class SendMessageHandler implements CommandHandler
{
    public function __construct(
        private MessageParticipantSource $participants,
        private ProjectJoinValidatorContract $edges,
        #[Locked]
        private InboxResolver $inboxResolver,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private MessageResolver $messageResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws InboxUnavailable
     * @throws CrossProjectEdge when an agent writes to the default inbox of an agent of another project
     */
    public function handle(SendMessageCommand $command): Generator
    {
        $sender = $command->dispatchedBy();
        $inbox = $this->inboxFor($command->inboxId, $sender);
        $messageId = $this->newMessage($command, $inbox, $sender)->getKey();

        if (! $command->purpose->wakesReaders()) {
            return $messageId;
        }

        yield from $this->attentionRequests($inbox, $sender, $messageId);

        return $messageId;
    }

    /**
     * The message, numbered next in its inbox.
     */
    private function newMessage(SendMessageCommand $command, Inbox $inbox, ActorReference $sender): Message
    {
        $target = $this->target($command, $inbox);
        $number = $inbox->takeMessageNumber();
        $driverKey = $this->senderDriverKey($sender);

        return Message::create($inbox, $number, $sender, $command->body, $target, $command->purpose, $driverKey);
    }

    private function inboxFor(string $inboxId, ActorReference $actor): Inbox
    {
        $isJournal = $actor->isSameAs(ActorReference::system());

        if (! $isJournal && ! $this->inboxMemberResolver->isAttached($inboxId, $actor)->resolve()) {
            throw InboxUnavailable::forActor($inboxId);
        }

        $inbox = $this->inboxResolver->oneById($inboxId)->resolve();

        if (! $isJournal) {
            $this->assertSameProjectAsHolder($this->participants->sender($actor), $inbox);
        }

        return $inbox;
    }

    /**
     * An agent writes only to the default inbox of an agent of its own project; a user or a shared inbox is not
     * checked.
     *
     * @throws CrossProjectEdge
     */
    private function assertSameProjectAsHolder(MessageSender $sender, Inbox $inbox): void
    {
        if (! $sender instanceof Agent) {
            return;
        }

        $holder = $this->agentResolver->holdingDefaultInbox($inbox->id)->optional()->resolve();
        $holder->forAll(fn (Agent $agent) => $this->edges->assertJoinable($agent, $sender));
    }

    private function target(SendMessageCommand $command, Inbox $inbox): Message|null
    {
        if ($command->targetMessageNumber === null) {
            return null;
        }

        return $this->messageResolver->numberedIn($inbox->id, $command->targetMessageNumber)->one()->resolve();
    }

    /** @return Generator<int, AfterCommit, null, void> */
    private function attentionRequests(Inbox $inbox, ActorReference $sender, string $messageId): Generator
    {
        $recipients = $this->inboxMemberResolver->attachedTo([$inbox->id], Agent::class)->resolve();
        $agentIds = array_column($recipients, 'id');
        $running = $this->agentSessionResolver->runningAgentIds($agentIds)->resolve();

        foreach ($recipients as $agent) {
            if (! $sender->isSameAs($agent) && ! in_array($agent->id, $running, true)) {
                yield new RequestMessageAttentionCommand($agent, $messageId)->afterCommit();
            }
        }
    }

    /**
     * The driver the sender's running session is on, for its message to keep; only an agent has a session.
     *
     * @return Option<DriverKey>
     */
    private function senderDriverKey(ActorReference $sender): Option
    {
        $session = $this->agentSessionResolver->liveFor($sender->id)->optional()->resolve();

        return $session->map(static fn (AgentSession $running) => $running->driver_key);
    }
}
