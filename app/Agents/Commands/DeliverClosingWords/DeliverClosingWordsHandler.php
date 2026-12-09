<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverClosingWords;

use App\Actors\ActorReference;
use App\Agents\Contracts\EditorBinding;
use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Agents\Support\ClosingWordsReply;
use App\Bus\Attributes\Atomic;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use Generator;
use PhpOption\None;
use PhpOption\Option;

#[Atomic]
final readonly class DeliverClosingWordsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('stack.agentId')]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private EditorInboxReader $editors,

    ) {}

    /** @return Generator<int, SendMessageCommand|Command<null>> */
    public function handle(DeliverClosingWordsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $reply = $this->closingReply($agent, $command->closingWords);

        if ($reply === null) {
            return;
        }

        yield $reply->message;

        if ($reply->admission->isDefined()) {
            yield $reply->admission->get();
        }
    }

    private function closingReply(Agent $agent, string $words): ClosingWordsReply|null
    {
        if (TaggedReply::isWrittenIn($words)) {
            $reply = TaggedReply::readFrom($words);

            return $this->replyInInbox($agent, $reply);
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
     * The upkeep of the editor binding the closing words went through.
     *
     * @return Option<Command<null>>
     */
    private function admissionOf(EditorBinding $binding): Option
    {
        return $this->editors->messageAdmission($binding->editorInbox());
    }
}
