<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Models\Question;

/**
 * Writes the answer to a question in the chat of the question, so its agent goes on with it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class WriteQuestionAnswer implements Job
{
    /**
     * @param  string  $questionId
     * @param  int  $number
     * @param  string  $answer
     * @param  Option<string>  $inboxId  the chat the question was raised in; none for one raised outside a chat
     */
    public function __construct(
        public string $questionId,
        public int $number,
        public string $answer,
        public Option $inboxId = new None(),
    ) {}

    /**
     * Writes the answer once in the question's chat, so its agent always has it; an answer given by someone outside the
     * chat is written by the chat's user and names who gave it. An agent asked where no user reads along gets it as a
     * notice, and nobody else does. Nothing for a question with no chat.
     */
    public function handle(
        ChatApi $chat,
        InboxesApi $inboxes,
        UserChats $chats,
        AgentsApi $agents,
        CurrentActor $current,
    ): void {
        $question = Question::query()->findOrFail($this->questionId);

        foreach ($this->inboxId as $inboxId) {
            $writerId = $current->actor()->actorId();
            $filters = InboxFilters::all()->withMembers()->only($inboxId);
            $members = $inboxes->findMany($filters)->get($inboxId)?->memberActorIds() ?? [];
            $isMember = in_array($writerId, $members, true);
            $writer = $isMember ? new Some($writerId) : $chats->userIn($inboxId);

            if ($question->shown_inbox_id->isDefined() || $writer->isEmpty()) {
                $agents->startWith(new RecordNotice($question->actor_id, $this->record(), $this->answerOf($current)));

                continue;
            }

            $body = $isMember ? self::messageOf($this->number, $this->answer) : $this->answerOf($current);

            $current->actingAs($writer->get(), function () use ($chat, $inboxId, $body): void {
                $chat->writeReply($inboxId, $this->record(), $body);
            });
        }
    }

    /**
     * The question as a record.
     */
    private function record(): RecordReference
    {
        return RecordReference::to(Question::class, $this->questionId);
    }

    /**
     * The words that carry the answer and name who gave it.
     */
    private function answerOf(CurrentActor $current): string
    {
        return __('questions.jobs.write_question_answer.answer_of', [
            'name' => $current->actor()->name(),
            'number' => $this->number,
            'answer' => self::belowWhenLong($this->answer),
        ]);
    }

    /**
     * The message that carries the answer to the question's number.
     */
    public static function messageOf(int $number, string $answer): string
    {
        return __('questions.jobs.write_question_answer.message_of', [
            'number' => $number,
            'answer' => self::belowWhenLong($answer),
        ]);
    }

    /**
     * An answer of more than one line starts on a line of its own, so its list stays a list.
     */
    private static function belowWhenLong(string $answer): string
    {
        if (str_contains($answer, "\n")) {
            return "\n\n{$answer}";
        }

        return $answer;
    }
}
