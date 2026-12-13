<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use PhpOption\None;

/**
 * Writes the answer to a question in the chat it was asked in, so its agent goes on with it.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class WriteQuestionAnswer
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private CurrentActor $actor,
    ) {}

    /**
     * Creates the message that carries the answer; none for a question asked in no chat the answering actor is in.
     */
    public function handle(QuestionAnswered $answered): void
    {
        $record = RecordReference::to(Question::class, $answered->questionId);
        $mark = ChatMark::query()->ofRecord($record)->option()->filter($this->isInChat(...));
        $body = self::messageOf($answered);
        $data = CreateMessageData::from(['body' => $body]);

        foreach ($mark as $found) {
            $this->commands->dispatch(new CreateMessageCommand($found->inbox_id, $data, None::create()));
        }
    }

    /**
     * Whether the actor who answered is in the mark's chat.
     */
    private function isInChat(ChatMark $mark): bool
    {
        $memberIds = $this->inboxes->memberIdsOf($mark->inbox_id);

        return in_array($this->actor->actor()->getKey(), $memberIds, true);
    }

    /**
     * The message that carries the answer to the question's number.
     */
    public static function messageOf(QuestionAnswered $answered): string
    {
        return __('chat.listeners.write_question_answer.message_of', [
            'number' => $answered->number,
            'answer' => $answered->answer,
        ]);
    }
}
