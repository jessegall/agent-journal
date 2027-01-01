<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\RecordReplySender;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Events\AnswerUnwritten;
use Domain\Questions\Models\Question;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Gives the answer to a question to the agent that raised it, in its chat or as a notice, so it goes on.
 */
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
     * Delivers the answer to the agent in the question's chat or as a notice.
     * An answer from outside the chat names its author.
     */
    public function handle(
        RecordReplySender $replies,
        InboxesApi $inboxes,
        UserChats $chats,
        Dispatcher $events,
        CurrentActor $current,
    ): void {
        $question = Question::query()->findOrFail($this->questionId);

        $notice = new RecordNotice($question->actor_id, $this->record(), $this->answerOf($current));

        // The card says how it was judged, so no message repeats it in the chat; the agent is told by itself.
        if ($question->verdict->isDefined()) {
            $writerId = $current->actor()->actorId();

            $events->dispatch(new AnswerUnwritten($notice->actorId(), $notice->source(), $notice->text(), $writerId));

            return;
        }

        foreach ($this->inboxId as $inboxId) {
            $writerId = $current->actor()->actorId();
            $isMember = $inboxes->exists(InboxFilters::all()->only($inboxId)->withAnyOf([$writerId]));
            $writer = $this->writerFor($chats, $inboxId, $writerId, $isMember);

            if ($question->shown_inbox_id->isDefined() || $writer->isEmpty()) {
                $events->dispatch(new AnswerUnwritten($notice->actorId(), $notice->source(), $notice->text(), $writerId));

                continue;
            }

            $body = $this->messageFor($current, $isMember);

            $send = static function () use ($replies, $inboxId, $notice, $body): void {
                $replies->send($inboxId, $notice, $body);
            };

            if ($isMember) {
                $current->actingAs($writer->get(), $send);

                continue;
            }

            $current->standingInFor($writer->get(), $send);
        }
    }

    /**
     * The writer who delivers the answer in the chat.
     *
     * @param  UserChats  $chats
     * @param  string  $inboxId
     * @param  string  $writerId
     * @param  bool  $isMember
     * @return Option<string>
     */
    private function writerFor(UserChats $chats, string $inboxId, string $writerId, bool $isMember): Option
    {
        if ($isMember) {
            return new Some($writerId);
        }

        return $chats->userIn($inboxId);
    }

    /**
     * The answer as it is written in the chat.
     */
    private function messageFor(CurrentActor $current, bool $isMember): string
    {
        if ($isMember) {
            return self::messageOf($this->number, $this->answer);
        }

        return $this->answerOf($current);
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
        return __('questions.prompts.answer_of', [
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
        return __('questions.prompts.message_of', [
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
