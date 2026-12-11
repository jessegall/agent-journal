<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Chat\ChatStore;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\QuestionsStore;

/**
 * Puts a question an agent asked in the chat the agent works in, where it is drawn as a card to answer.
 */
final readonly class MarkAskedQuestion
{
    public function __construct(private ChatStore $chats, private QuestionsStore $questions) {}

    /**
     * Creates the question's mark in the asking actor's chat; an actor working in no chat gets none.
     */
    public function handle(QuestionCreated $created): void
    {
        $askerId = $this->questions->findOrFail($created->questionId)->actor_id;

        foreach ($this->chats->chatOfActorRun($askerId) as $inboxId) {
            $mark = new CreateChatMarkData($inboxId, ChatMarkType::Question, $created->questionId);
            $this->chats->createMark($askerId, $mark);
        }
    }
}
