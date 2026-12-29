<?php

declare(strict_types=1);

namespace Domain\Questions\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Models\Question;

/**
 * A question is for who reads the chat it was put in, and for the user its agent works for. Who may write in that chat
 * answers it.
 */
final readonly class QuestionPolicy
{
    public function __construct(private ActorUserReader $users, private InboxesApi $inboxes) {}

    /**
     * Whether the actor may read the question.
     */
    public function view(Actor $actor, Question $question): bool
    {
        return Question::query()->whereKey($question->id)->visibleTo($actor)->exists();
    }

    /**
     * Whether the actor may answer or change the question.
     */
    public function update(Actor $actor, Question $question): bool
    {
        return $question->isOfChildOf($actor)
            || $this->users->manages($actor, $question->actor_id)
            || $this->isInChatOf($actor, $question);
    }

    /**
     * Whether the actor may delete the question.
     */
    public function delete(Actor $actor, Question $question): bool
    {
        return $this->update($actor, $question);
    }

    /**
     * Whether the actor may write in a chat the question stands in, and so answer it.
     */
    private function isInChatOf(Actor $actor, Question $question): bool
    {
        $inboxIds = [...$question->inbox_id, ...$question->shown_inbox_id];

        return $this->inboxes->exists(InboxFilters::writableBy($actor)->only($inboxIds));
    }
}
