<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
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
     * chat is written by the chat's user and names who gave it. Nothing for a question with no chat.
     */
    public function handle(ChatApi $chat, InboxesApi $inboxes, ActorResolver $actors, CurrentActor $current): void
    {
        $record = RecordReference::to(Question::class, $this->questionId);

        foreach ($this->inboxId as $inboxId) {
            $memberIds = $inboxes->memberActorIds($inboxId);

            if (in_array($current->actor()->actorId(), $memberIds, true)) {
                $chat->writeReply($inboxId, $record, self::messageOf($this->number, $this->answer));

                continue;
            }

            foreach ($this->userOf($actors, $memberIds) as $userId) {
                $this->writeAs($userId, $inboxId, $chat, $current);
            }
        }
    }

    /**
     * Writes the answer as the user of the chat, naming who gave it.
     */
    private function writeAs(string $userId, string $inboxId, ChatApi $chat, CurrentActor $current): void
    {
        $record = RecordReference::to(Question::class, $this->questionId);

        $body = __('questions.jobs.write_question_answer.answer_of', [
            'name' => $current->actor()->name(),
            'number' => $this->number,
            'answer' => self::belowWhenLong($this->answer),
        ]);

        $current->actingAs($userId, static function () use ($chat, $inboxId, $record, $body): void {
            $chat->writeReply($inboxId, $record, $body);
        });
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

    /**
     * The member of the chat who is a user, not an agent; none in a chat of agents alone.
     *
     * @param  ActorResolver  $actors
     * @param  list<string>  $memberIds
     * @return Option<string>
     */
    private function userOf(ActorResolver $actors, array $memberIds): Option
    {
        $members = array_map($actors->actorOf(...), $memberIds);

        return Option::fromValue(array_find($members, new UserActorType()->includes(...)))
            ->map(static fn (Actor $user): string => $user->actorId());
    }
}
