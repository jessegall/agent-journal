<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AnswerWaitingMessages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Support\InboxAgentReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Generator;

#[Handles(AnswerWaitingMessagesCommand::class)]
final readonly class AnswerWaitingMessagesHandler extends CommandHandler
{
    public function __construct(
        private InboxAgentReader $agents,
        private ActorResolver $actors,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Queues for each agent a turn on the newest message that waits for it, which takes the others with it.
     *
     * @param  InboxContract  $inbox
     * @return Generator<mixed, ReplyToMessage>
     */
    public function handle(InboxContract $inbox): Generator
    {
        foreach ($this->agents->actorIdsIn($inbox->id) as $actorId) {
            $waiting = MessageFilters::inInbox($inbox->id)->waitingFor($this->actors->actorOf($actorId))->last(1);

            foreach ($this->inboxes->findMessages($waiting, new MessageHeaders()) as $message) {
                yield new ReplyToMessage($actorId, $inbox->id, $message->id);
            }
        }
    }
}
