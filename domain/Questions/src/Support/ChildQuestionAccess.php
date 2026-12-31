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
use Spatie\LaravelData\Optional;

/**
 * Says whether a user lets an agent hear and answer the questions of the agents it started.
 */
final readonly class ChildQuestionAccess
{
    public function __construct(private AgentsApi $agents, private UserActorType $users) {}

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
     * Refuses a change by an agent to a question for a user alone, but for the one that asked withdrawing it.
     */
    public function assertMayChange(Question $question, Actor $actor, UpdateQuestionData $data): void
    {
        if (! $question->isForUserOnly() || $this->users->includes($actor)) {
            return;
        }

        $isWithdrawal = $data->status === QuestionStatus::Withdrawn
            && $data->title instanceof Optional
            && $data->context instanceof Optional;

        if ($question->actor_id !== $actor->actorId() || ! $isWithdrawal) {
            throw QuestionRefused::userOnly($question->number);
        }
    }
}
