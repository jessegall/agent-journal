<?php

declare(strict_types=1);

namespace Domain\Questions\Jobs;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\Chat;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Models\Question;

/**
 * Writes the answer to a question in the chat of the question, so its agent goes on with it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class WriteQuestionAnswer implements Job
{
    public function __construct(public string $questionId, public int $number, public string $answer) {}

    /**
     * Writes the answer once in the question's chat, so its agent always has it; an answer given by someone outside the
     * chat is written by the chat's user and names who gave it. Nothing for a question with no chat.
     */
    public function handle(Chat $chat, Inboxes $inboxes, ActorResolver $actors, CurrentActor $current): void
    {
        $record = RecordReference::to(Question::class, $this->questionId);

        foreach ($chat->chatIdShowing($record) as $inboxId) {
            $memberIds = $inboxes->find($inboxId, InboxFilters::all()->withMembers())
                ->map(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
                ->getOrElse([]);

            if (in_array($current->actor()->getKey(), $memberIds, true)) {
                $chat->writeReply($record, body: self::messageOf($this->number, $this->answer));

                continue;
            }

            foreach ($this->userOf($actors, $memberIds) as $userId) {
                $this->writeAs($userId, $record, $chat, $current);
            }
        }
    }

    /**
     * Writes the answer as the user of the chat, naming who gave it.
     */
    private function writeAs(string $userId, RecordReference $record, Chat $chat, CurrentActor $current): void
    {
        $body = __('questions.jobs.write_question_answer.answer_of', [
            'name' => $current->actor()->name(),
            'number' => $this->number,
            'answer' => $this->answer,
        ]);

        $current->actingAs($userId, static function () use ($chat, $record, $body): void {
            $chat->writeReply($record, $body);
        });
    }

    /**
     * The message that carries the answer to the question's number.
     */
    public static function messageOf(int $number, string $answer): string
    {
        return __('questions.jobs.write_question_answer.message_of', [
            'number' => $number,
            'answer' => $answer,
        ]);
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
            ->map(static fn (Actor $user): string => $user->getKey());
    }
}
