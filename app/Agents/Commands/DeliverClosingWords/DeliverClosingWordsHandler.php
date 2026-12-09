<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverClosingWords;

use App\Actors\ActorReference;
use App\Agents\Commands\RecordTurnStage\RecordTurnStageCommand;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Agents\Support\ClosingWordsReply;
use App\Bus\Attributes\Atomic;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Sessions\Enums\TurnStage;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use Generator;
use PhpOption\None;
use PhpOption\Option;

#[Atomic]
final readonly class DeliverClosingWordsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('stack.sessionId'), Load('agent', 'liveTurn')]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private EditorInboxReader $editors,

    ) {}

    /**
     * A tagged final goes where its tag points; an untagged one to the one inbox its turn answers, as a reply to the
     * newest message there, and stays undelivered, its turn marked, when the turn answers several inboxes.
     *
     * @return Generator<int, SendMessageCommand|RecordTurnStageCommand|Command<null>>
     */
    public function handle(DeliverClosingWordsCommand $command): Generator
    {
        $session = $this->session->resolve();

        $words = $command->closingWords;

        if ($this->isUnroutable($words, $session)) {
            yield new RecordTurnStageCommand($session->id, $session->liveTurn->id, TurnStage::ReplyUnrouted);

            return;
        }

        $reply = $this->closingReply($session, $words);

        if ($reply === null) {
            return;
        }

        yield $reply->message;

        if ($reply->admission->isDefined()) {
            yield $reply->admission->get();
        }
    }

    private function closingReply(AgentSession $session, string $words): ClosingWordsReply|null
    {
        $agent = $session->agent;

        if (TaggedReply::isWrittenIn($words)) {
            $reply = TaggedReply::readFrom($words);

            return $this->replyInInbox($agent, $reply);
        }

        $newestReceipt = Option::fromValue($session->liveTurn?->newestCarriedMessage);

        if ($newestReceipt->isDefined()) {
            return $this->replyToCarried($agent, $newestReceipt->get(), $words);
        }

        $inbox = $agent->parentInbox();

        if ($inbox->isEmpty()) {
            return null;
        }

        $message = new SendMessageCommand($inbox->get()->id, $words);

        return new ClosingWordsReply($message, None::create());
    }

    private function replyInInbox(Agent $agent, TaggedReply $reply): ClosingWordsReply|null
    {
        $inbox = InboxResolver::one($reply->inboxId)->resolve();
        $binding = $inbox->editor_binding;
        $actor = ActorReference::of($agent);

        $isRefusedByEditor = $binding->isDefined() && ! $binding->get()->allowsClosingWordsOf($actor);
        $isReplySkipped = $isRefusedByEditor || $inbox->isMessageRepliedBy($reply->messageNumber, $agent);

        if ($isReplySkipped) {
            return null;
        }

        $message = new SendMessageCommand($reply->inboxId, $reply->body, $reply->messageNumber);
        $admission = $binding->flatMap($this->admissionOf(...));

        return new ClosingWordsReply($message, $admission);
    }

    /**
     * The untagged final as a reply to the newest message its turn carried; none when the agent already replied there.
     */
    private function replyToCarried(
        Agent $agent,
        TurnOriginReceipt $newestReceipt,
        string $words,
    ): ClosingWordsReply|null {
        $inbox = InboxResolver::one($newestReceipt->inbox_id)->resolve();

        if ($inbox->isMessageRepliedBy($newestReceipt->message_number, $agent)) {
            return null;
        }

        $message = new SendMessageCommand($inbox->id, $words, $newestReceipt->message_number);

        return new ClosingWordsReply($message, None::create());
    }

    /**
     * Whether the final names no inbox while its turn carried messages of more than one.
     *
     * @phpstan-assert-if-true !null $session->liveTurn
     */
    private function isUnroutable(string $words, AgentSession $session): bool
    {
        $turn = $session->liveTurn;

        if ($turn === null) {
            return false;
        }

        if (TaggedReply::isWrittenIn($words)) {
            return false;
        }

        return count($turn->carriedInboxIds()) > 1;
    }

    /**
     * The upkeep of the editor binding the closing words went through.
     *
     * @return Option<Command<null>>
     */
    private function admissionOf(EditorBinding $binding): Option
    {
        return $this->editors->messageAdmission($binding->editorInbox());
    }
}
