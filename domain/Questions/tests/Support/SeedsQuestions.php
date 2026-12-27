<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Resources\QuestionResource;

/**
 * Seeds a question of the signed-in actor.
 */
trait SeedsQuestions
{
    /**
     * A new question.
     */
    private function question(): QuestionResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );
    }
}
