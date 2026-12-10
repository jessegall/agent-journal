<?php

declare(strict_types=1);

namespace App\Messages\Commands\SendMessage;

use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Actors\Commands\RequestActorAttention\RequestActorAttentionCommand;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Drivers\DriverKey;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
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
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Many, Scoped(AgentSessionResolver::RUNNING_IN_INBOX)]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, Message>
     */
    public function handle(SendMessageCommand $command): Generator
    {
        $sender = $command->actor();

        $inbox = $this->inbox->resolve();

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

    private function target(SendMessageCommand $command, Inbox $inbox): Message|null
    {
        $targetMessageNumber = $command->targetMessageNumber;

        if ($targetMessageNumber === null) {
            return null;
        }

        return $inbox->messageNumbered($targetMessageNumber);
    }

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    private function attentionRequests(Inbox $inbox, ActorReference $sender, string $messageId): Generator
    {
        $recipients = $inbox->activeActorsOfType(Agent::class);
        $sessions = $this->sessions->resolve()->all();
        $agentIds = array_map(static fn (AgentSession $session): string => $session->agent_id, $sessions);
        $running = array_values(array_unique($agentIds));

        foreach ($recipients as $agent) {
            if (! $this->needsAttention($sender, $agent, $running)) {
                continue;
            }

            $origin = AttentionOrigin::message($messageId);
            $attention = new RequestActorAttentionCommand($agent, $origin);

            yield $this->afterCommit($attention);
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
        $session = $agent->flatMap($this->liveSessionOf(...));

        return $session->map(static fn (AgentSession $running) => $running->driver_key);
    }

    /**
     * @return Option<AgentSession>
     */
    private function liveSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession);
    }

    /**
     * @param  list<string>  $running
     */
    private function needsAttention(ActorReference $sender, ActorReference $recipient, array $running): bool
    {
        return ! $sender->isSameAs($recipient) && ! in_array($recipient->id, $running, true);
    }
}
