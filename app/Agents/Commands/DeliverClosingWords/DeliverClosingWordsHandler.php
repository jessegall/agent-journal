<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeliverClosingWords;

use App\Agents\Contracts\EditorInboxReader;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Agents\Support\ClosingWordsReply;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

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

        #[Resolver]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private EditorInboxReader $editors,

    ) {}

    /** @return Generator<int, SendMessageCommand|AfterCommit> */
    public function handle(DeliverClosingWordsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $reply = $this->closingReply($agent, $command->closingWords);

        if ($reply === null) {
            return;
        }

        yield $reply->message;

        $followUp = $reply->afterSending();

        if ($followUp !== null) {
            yield $followUp;
        }
    }

    private function closingReply(Agent $agent, string $closingWords): ClosingWordsReply|null
    {
        if (TaggedReply::isWrittenIn($closingWords)) {
            $reply = TaggedReply::readFrom($closingWords);

            return $this->replyInInbox($agent, $reply);
        }

        $inbox = $this->inbox->sharedWithParentFor($agent)->resolve();

        if ($inbox->isEmpty()) {
            return null;
        }

        $message = new SendMessageCommand($inbox->get()->id, $closingWords);

        return new ClosingWordsReply($message);
    }

    private function replyInInbox(Agent $agent, TaggedReply $reply): ClosingWordsReply|null
    {
        $admission = $this->editors->admitClosingWords($reply->inboxId, $agent);

        if (! $this->isAllowed($admission)) {
            return null;
        }

        $inbox = InboxResolver::one($reply->inboxId)->resolve();

        if ($inbox->isMessageRepliedBy($reply->messageNumber, $agent)) {
            return null;
        }

        $message = new SendMessageCommand($reply->inboxId, $reply->body, $reply->messageNumber);

        return new ClosingWordsReply($message, $admission);
    }

    private function isAllowed(\App\Agents\Support\ClosingWordsAdmission $admission): bool
    {
        return (bool) ($admission->isAllowed);
    }
}
