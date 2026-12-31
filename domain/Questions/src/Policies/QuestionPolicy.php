<?php

declare(strict_types=1);

namespace Domain\Questions\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Questions\Models\Question;
use Illuminate\Auth\Access\Response;

/**
 * A question is for who reads the chat it was put in, and for the user its agent works for. Who may write in that chat
 * answers it.
 */
final readonly class QuestionPolicy
{
    public function __construct(
        private ActorUserReader $users,
        private InboxesApi $inboxes,
        private UserActorType $userType,
    ) {}

    /**
     * Whether the actor may read the question.
     */
    public function view(Actor $actor, Question $question): bool
    {
        return Question::query()->whereKey($question->id)->visibleTo($actor)->exists();
    }

    /**
     * Whether the actor may answer or change the question; of the agents only the one that asked, when only a user may
     * answer it.
     */
    public function update(Actor $actor, Question $question): Response|bool
    {
        if ($question->isForUserOnly() && ! $this->userType->includes($actor)) {
            return $this->mayWithdraw($actor, $question);
        }

        return $question->isOfChildOf($actor)
            || $this->users->manages($actor, $question->actor_id)
            || $this->isInChatOf($actor, $question);
    }

    /**
     * Whether the actor may delete the question.
     */
    public function delete(Actor $actor, Question $question): Response|bool
    {
        return $this->update($actor, $question);
    }

    /**
     * Whether an agent may touch a question for a user alone: only the one that asked, which may cancel it.
     */
    private function mayWithdraw(Actor $actor, Question $question): Response
    {
        if ($question->actor_id === $actor->actorId()) {
            return Response::allow();
        }

        return Response::deny(__('questions.refused.user_only', ['number' => $question->number]));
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
