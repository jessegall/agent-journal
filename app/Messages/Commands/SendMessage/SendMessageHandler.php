<?php

declare(strict_types=1);

namespace App\Messages\Commands\SendMessage;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Concerns\InteractsWithBus;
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
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Sends the message as the actor in hand, whom the inbox's policy admits; a target must be a message of the same inbox. Waiting readers receive the fact before they are asked for attention.
 */
final readonly class SendMessageHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  InboxResolver<Inbox>  $inbox
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     * @param  AgentResolver<Option<Agent>>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Many, Scoped(AgentSessionResolver::RUNNING_IN_INBOX)]
        private AgentSessionResolver $sessions,

        #[Optional, Scoped(AgentResolver::HOLDING_DEFAULT_INBOX)]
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
        $origin = ActorReference::of($sender);

        if (! ActorAbility::WorksInSessions->isHeldBy($origin)) {
            return;
        }

        $holder = $this->agent->resolve();
        $holder->forAll(fn (Agent $agent) => $this->edges->assertJoinable($agent, $sender));
    }

    private function target(SendMessageCommand $command, Inbox $inbox): Message|null
    {
        $targetMessageNumber = $command->targetMessageNumber;

        if ($targetMessageNumber === null) {
            return null;
        }

        return $inbox->messageNumbered($targetMessageNumber);
    }

    /** @return Generator<int, AfterCommit, null, void> */
    private function attentionRequests(Inbox $inbox, ActorReference $sender, string $messageId): Generator
    {
        $recipients = $inbox->activeActorsOfType(Agent::class);
        $running = $this->sessions->resolve()->pluck('agent_id')->unique()->values()->all();

        foreach ($recipients as $agent) {
            if (self::needsAttention($sender, $agent, $running)) {
                $attention = new RequestMessageAttentionCommand(agent: $agent, inboxId: $inbox->id, messageId: $messageId);

                yield $this->afterCommit($attention);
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

    /** @param list<string> $running */
    private static function needsAttention(ActorReference $sender, ActorReference $recipient, array $running): bool
    {
        return ! $sender->isSameAs($recipient) && ! in_array($recipient->id, $running, true);
    }
}
