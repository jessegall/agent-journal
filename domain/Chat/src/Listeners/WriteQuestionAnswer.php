<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateQuestionAnswerMessage\CreateQuestionAnswerMessageCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use PhpOption\Option;

/**
 * Writes the answer to a question in the chat it was asked in, so its agent goes on with it.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class WriteQuestionAnswer
{
    public function __construct(
        private CommandBus $commands,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private CurrentActor $actor,
    ) {}

    /**
     * Writes the answer once in the question's chat, so its agent always has it; an answer given by someone outside the
     * chat is written by the chat's user and names who gave it. Nothing for a question asked in no chat.
     */
    public function handle(QuestionAnswered $answered): void
    {
        $record = RecordReference::to(Question::class, $answered->questionId);

        foreach (ChatMark::query()->ofRecord($record)->option() as $mark) {
            $this->writeAnswer($mark, $answered);
        }
    }

    /**
     * Writes the answer in the mark's chat as the one who gave it, or as the chat's user when that one is not in it.
     */
    private function writeAnswer(ChatMark $mark, QuestionAnswered $answered): void
    {
        $answeredBy = $this->actor->actor();
        $memberIds = $this->inboxes->memberIdsOf($mark->inbox_id);
        $isMember = in_array($answeredBy->getKey(), $memberIds, true);

        if ($isMember) {
            $data = CreateMessageData::from(['body' => self::messageOf($answered)]);

            $this->commands->dispatch(new CreateQuestionAnswerMessageCommand($mark->id, $data));

            return;
        }

        $body = __('chat.listeners.write_question_answer.answer_of', [
            'name' => $answeredBy->name(),
            'number' => $answered->number,
            'answer' => $answered->answer,
        ]);

        $data = CreateMessageData::from(['body' => $body]);
        $command = new CreateQuestionAnswerMessageCommand($mark->id, $data);

        foreach ($this->userOf($memberIds) as $userId) {
            $this->actor->actingAs($userId, fn (): mixed => $this->commands->dispatch($command));
        }
    }

    /**
     * The member of the chat who is a user, not an agent; none in a chat of agents alone.
     *
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    private function userOf(array $memberIds): Option
    {
        return Option::fromValue(array_find($memberIds, $this->isUser(...)));
    }

    /**
     * Whether the actor is a user, not an agent.
     */
    private function isUser(string $actorId): bool
    {
        return ! $this->agents->isAgent($actorId);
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
