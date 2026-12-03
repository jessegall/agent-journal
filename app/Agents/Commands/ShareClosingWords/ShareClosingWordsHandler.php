<?php

declare(strict_types=1);

namespace App\Agents\Commands\ShareClosingWords;

use App\Agents\Dtos\TaggedReply;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use Generator;

#[AtomicChildren('The closing words are sent in the stop hook\'s own unit, so a refused send fails the share with it.')]
final readonly class ShareClosingWordsHandler implements CommandHandler
{
    /**
     * @return Generator<int, SendMessageCommand>
     */
    public function handle(ShareClosingWordsCommand $command): Generator
    {
        $agent = Agent::findExisting($command->stack->agentId);

        if (TaggedReply::isWrittenIn($command->closingWords)) {
            $reply = TaggedReply::readFrom($command->closingWords);

            yield from $this->replyWith($reply, $agent);

            return;
        }

        $inbox = $agent->findInboxSharedWithParent();

        if ($inbox !== null) {
            yield new SendMessageCommand($inbox->id, $command->closingWords);
        }
    }

    /**
     * A tagged reply is sent once: a message the agent already replied to through the tool gets no second reply.
     *
     * @return Generator<int, SendMessageCommand>
     */
    private function replyWith(TaggedReply $reply, Agent $agent): Generator
    {
        if (Message::isRepliedBy($reply->inboxId, $reply->messageNumber, $agent)) {
            return;
        }

        yield new SendMessageCommand($reply->inboxId, $reply->body, $reply->messageNumber);
    }
}
