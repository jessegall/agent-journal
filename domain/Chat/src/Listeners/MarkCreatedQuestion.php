<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\DriverRunStore;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Agents\InboxSubject;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\QuestionsApi;
use PhpOption\None;

/**
 * Puts a question an agent asked in the chat the agent works in, where it is drawn as a card to answer.
 */
final readonly class MarkCreatedQuestion
{
    public function __construct(
        private DriverRunStore $runs,
        private QuestionsApi $questions,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the question's mark in the asking actor's chat; an actor working in no chat gets none.
     */
    public function handle(QuestionCreated $created): void
    {
        $actorId = $this->questions->findOrFail($created->questionId)->actor_id;

        $chat = $this->runs->lastSubjectOf(
            $actorId,
            InboxSubject::PREFIX,
        )->flatMap(InboxSubject::inboxIdOf(...));

        foreach ($chat as $inboxId) {
            $data = CreateChatMarkData::from(['type' => ChatMarkType::Question, 'subject' => $created->questionId]);

            $this->commands->dispatch(
                new CreateChatMarkCommand($inboxId, $data, None::create()),
            );
        }
    }
}
