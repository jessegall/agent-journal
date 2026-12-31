<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AnswerWaitingMessages;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Support\InboxAgentReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Generator;

#[Handles(AnswerWaitingMessagesCommand::class)]
final readonly class AnswerWaitingMessagesHandler extends CommandHandler
{
    public function __construct(
        private InboxAgentReader $agents,
        private InboxesApi $inboxes,
        private ReplyTriggerResolver $triggers,
    ) {}

    /**
     * Queues for each agent a turn on the newest message that waits for it, which takes the others with it.
     *
     * @param  InboxContract  $inbox
     * @return Generator<mixed, DeliverMessage>
     */
    public function handle(InboxContract $inbox): Generator
    {
        $waitingIds = $this->agents->actorIdsIn($inbox->id);
        $filters = MessageFilters::newestUnreadPerReader($inbox->id, $waitingIds)->withAwaitedReaders();

        foreach ($this->inboxes->findMessages($filters)->sortByDesc('number') as $message) {
            $readerIds = array_intersect($waitingIds, $message->awaitedReaderIds());

            $isForPerson = new Some($this->triggers->isUser($message->actorId));

            foreach ($readerIds as $actorId) {
                yield new DeliverMessage(new ReplyToMessage($actorId, $inbox->id, $message->id), $isForPerson);
            }

            $waitingIds = array_diff($waitingIds, $readerIds);
        }
    }
}
