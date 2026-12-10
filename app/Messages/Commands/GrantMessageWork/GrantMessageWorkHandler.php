<?php

declare(strict_types=1);

namespace App\Messages\Commands\GrantMessageWork;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Models\Inbox;
use App\Messages\Contracts\MessageParticipantSource;
use App\Messages\Enums\ReaderAction;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Sessions\Contracts\ProfileSettingsReader;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;
use PhpOption\Option;

/**
 * Admits the dispatching actor's independent grant on the message; a reader never takes part for someone else, and
 * a replay answers the saved grant and raises nothing more.
 *
 * @deprecated
 */
final readonly class GrantMessageWorkHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private MessageParticipantSource $participants,
        private ProfileSettingsReader $profiles,
        private ServerClock $clock,

    ) {}

    public function handle(GrantMessageWorkCommand $command): bool
    {
        $reader = $command->actor();

        // The reader's work is asked first, so a reader that only reads never locks the inbox.
        if ($this->readerActionOf($reader) !== ReaderAction::Participate) {
            return false;
        }

        $message = $this->inbox->byId($command->inboxId)->resolve()->getMessage($command->messageId);

        if (! $this->canParticipate($message, $reader)) {
            return false;
        }

        $this->grant($message, $reader);

        return true;
    }

    /**
     * What the reader does with messages: a user observes, an agent that never ran takes part, and an agent's session
     * follows its start profile.
     */
    private function readerActionOf(ActorReference $reader): ReaderAction
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($reader)) {
            return ReaderAction::Observe;
        }

        $agent = AgentResolver::option($reader->id)->resolve();
        $found = $agent->flatMap($this->liveOrLatestSessionOf(...));

        if ($found->isEmpty()) {
            return ReaderAction::Participate;
        }

        $session = $found->get();

        if ($session->profile_key === null || $session->profile_revision === null) {
            return ReaderAction::Participate;
        }

        return $this->profiles->messageWork($session->profile_key, $session->profile_revision);
    }

    /**
     * @return Option<AgentSession>
     */
    private function liveOrLatestSessionOf(Agent $agent): Option
    {
        return Option::fromValue($agent->liveSession ?? $agent->latestSession);
    }

    /**
     * Whether the reader may take part in the message: it expects a reply, the reader is attached to its inbox now and
     * read it.
     */
    private function canParticipate(Message $message, ActorReference $reader): bool
    {
        $entry = $this->participants->reader($reader);

        return $message->expectsReply()
            && $message->inbox->hasActiveMember($reader)
            && $message->readEntryOf($entry)->isDefined();
    }

    /**
     * Saves the reader's grant on the message, once.
     */
    private function grant(Message $message, ActorReference $reader): void
    {
        if ($message->handlingBy($reader)->isDefined()) {
            return;
        }

        $now = $this->clock->now();
        $message->advanceHandlingRevision();
        $message->createMessageHandling($reader, $now);
    }
}
