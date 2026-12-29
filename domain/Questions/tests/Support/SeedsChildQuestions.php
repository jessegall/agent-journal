<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\QuestionChoiceData;
use Domain\Questions\Resources\QuestionResource;

/**
 * Seeds a user, a parent agent in a chat with that user, its child agent, and questions the child asks.
 */
trait SeedsChildQuestions
{
    use SeedsAssignments;

    private Actor $user;

    private AgentResource $parent;

    private AgentResource $child;

    /**
     * Makes the user, the parent with a chat of both, and the child.
     */
    private function seedFamily(): void
    {
        $this->user = $this->actor();

        [$this->parent, $this->child] = $this->assignedFamily();

        $this->openInbox('Talk', [$this->user, $this->parent]);
    }

    /**
     * A question the actor asks, with a choice that has a note and one without.
     */
    private function askedBy(Actor $asker, string $title = 'Which database?'): QuestionResource
    {
        $choices = [
            new QuestionChoiceData('Postgres', new Some('One more service.')),
            QuestionChoiceData::from(['label' => 'SQLite']),
        ];

        $data = CreateQuestionData::new(title: $title, context: "We need a store.\nIt has to last.", choices: $choices);

        return $this->asActor($asker, fn (): QuestionResource => $this->dispatch(new CreateQuestionCommand($data)));
    }

    /**
     * What the actor is told when it asks for its next tool.
     */
    private function toldTo(Actor $actor): string
    {
        return $this->toolRequestOf($actor)->context->getOrElse('');
    }
}
