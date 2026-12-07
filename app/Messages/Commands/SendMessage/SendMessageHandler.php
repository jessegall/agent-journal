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
use App\Messages\Message\MessageParticipantSource;
use App\Messages\Models\Message;
use App\Projects\Contracts\ProjectJoinValidator as ProjectJoinValidatorContract;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, new PredicateScope('writableBy', new Bind('actor')))]

/**
 * Sends the message as the actor in hand, who must be attached to the inbox unless it is the journal itself; a target
 * must be a message of the same inbox. Waiting readers receive the fact before they are asked for attention.
 */
final readonly class SendMessageHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Resolver]
        private AgentSessionResolver $session,

        #[Resolver]
        private MessageResolver $message,

        #[Resolver]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private ProjectJoinValidatorContract $edges,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, Message>
     *
     * @throws CrossProjectEdge when an agent writes to the default inbox of an agent of another project
     */
    public function handle(SendMessageCommand $command): Generator
    {
        $sender = $command->actor();

        $inbox = $this->inboxFor($sender);
        $message = $this->newMessage($command, $inbox, $sender);

        if (! $command->purpose->wakesReaders()) {
            return $message;
        }

        yield from $this->attentionRequests($inbox, $sender, $message->id);

        return $message;
    }

    /**
     * The message, numbered next in its inbox.
     */
    private function newMessage(SendMessageCommand $command, Inbox $inbox, ActorReference $sender): Message
    {
        $target = $this->target($command, $inbox);
        $number = $inbox->takeMessageNumber();
        $driverKey = $this->senderDriverKey($sender);

        return $inbox->createMessage($number, $sender, $command->body, $target, $command->purpose, $driverKey);
    }

    private function inboxFor(ActorReference $actor): Inbox
    {
        $isJournal = $actor->isSameAs(ActorReference::system());
        $inbox = $this->inbox->resolve();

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

        $holder = $this->agent->holdingDefaultInbox($inbox->id)->optional()->resolve();
        $holder->forAll(fn (Agent $agent) => $this->edges->assertJoinable($agent, $sender));
    }

    private function target(SendMessageCommand $command, Inbox $inbox): Message|null
    {
        if ($command->targetMessageNumber === null) {
            return null;
        }

        return $this->message->numberedIn($inbox->id, $command->targetMessageNumber)->one()->resolve();
    }

    /** @return Generator<int, AfterCommit, null, void> */
    private function attentionRequests(Inbox $inbox, ActorReference $sender, string $messageId): Generator
    {
        $recipients = $inbox->activeActorsOfType(Agent::class);
        $agentIds = array_column($recipients, 'id');
        $running = $this->session->runningAgentIds($agentIds)->resolve();

        foreach ($recipients as $agent) {
            if (! $sender->isSameAs($agent) && ! in_array($agent->id, $running, true)) {
                yield new RequestMessageAttentionCommand(agent: $agent, messageId: $messageId)->afterCommit();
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
        $agent = AgentResolver::option($sender->id)->resolve();
        $session = $agent->flatMap(self::liveSessionOf(...));

        return $session->map(static fn (AgentSession $running) => $running->driver_key);
    }

    /**
     * @return Option<AgentSession>
     */
    private static function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }
}
