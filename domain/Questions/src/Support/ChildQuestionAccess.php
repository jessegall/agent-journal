<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Policies\QuestionPolicy;
use Spatie\LaravelData\Optional;

/**
 * Says whether a user lets an agent hear and answer the questions of the agents it started.
 */
final readonly class ChildQuestionAccess
{
    public function __construct(
        private AgentsApi $agents,
        private UserActorType $users,
        private QuestionPolicy $policy,
    ) {}

    /**
     * Whether the actor is an agent that may answer them.
     */
    public function isOpenTo(string $actorId): bool
    {
        return $this->agents->findFirst(AgentFilters::forActors($actorId))
            ->filter(static fn (AgentContract $agent): bool => $agent->answersChildQuestions)
            ->isDefined();
    }

    /**
     * Refuses an answer of an agent to a question for a user alone, and one of the agent above the one that asked while
     * it may not give one.
     */
    public function assertMayAnswer(Question $question, Actor $actor): void
    {
        if ($question->isForUserOnly() && ! $this->users->includes($actor)) {
            throw QuestionRefused::userOnly($question->number);
        }

        $isAbove = $question->parent_actor_id->isSameAs(new Some($actor->actorId()));

        if ($isAbove && ! $this->isOpenTo($actor->actorId())) {
            throw QuestionRefused::forTheUser($question->number);
        }
    }

    /**
     * Refuses a change by an agent to a question for a user alone, but for the one that asked withdrawing it or showing
     * a new version. A withdrawal with a reason and a new version are only for that agent or a user who may change it.
     */
    public function assertMayChange(Question $question, Actor $actor, UpdateQuestionData $data): void
    {
        if ($data->givenReason()->isDefined()) {
            $this->assertIsAskerOrUser($question, $actor);

            return;
        }

        if ($data->shows !== []) {
            $this->assertIsAskerOrUser($question, $actor);
        }

        if (! $question->isForUserOnly() || $this->users->includes($actor)) {
            return;
        }

        if ($question->actor_id !== $actor->actorId() || ! $this->isLeftToItsAsker($data)) {
            throw QuestionRefused::userOnly($question->number);
        }
    }

    /**
     * Whether the agent that asked may make the change to a question for a user alone.
     */
    private function isLeftToItsAsker(UpdateQuestionData $data): bool
    {
        return $this->isWithdrawal($data) || $data->isNewVersion();
    }

    /**
     * Whether the change withdraws the question and leaves its words.
     */
    private function isWithdrawal(UpdateQuestionData $data): bool
    {
        return $data->status === QuestionStatus::Withdrawn
            && $data->title instanceof Optional
            && $data->context instanceof Optional;
    }

    /**
     * Refuses an actor that neither asked the question nor is a user who may change it.
     */
    private function assertIsAskerOrUser(Question $question, Actor $actor): void
    {
        if ($question->actor_id === $actor->actorId()) {
            return;
        }

        if (! $this->users->includes($actor) || $this->policy->update($actor, $question) !== true) {
            throw QuestionRefused::notYours($question->number);
        }
    }
}
