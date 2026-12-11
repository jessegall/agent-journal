<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsStore;

/**
 * The request of a page about one question.
 */
final class QuestionRequest extends RecordRequest
{
    /**
     * The question the address names; not found when it does not exist.
     */
    public function record(): Question
    {
        return $this->makeStore(QuestionsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the question's id.
     */
    protected function routeParameter(): string
    {
        return 'question';
    }
}
