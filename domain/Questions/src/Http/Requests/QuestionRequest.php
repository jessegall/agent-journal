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
    protected const string PARAMETER = 'question';

    /**
     * The question the address names; not found when it does not exist.
     */
    public function question(): Question
    {
        return $this->store(QuestionsStore::class)->findOrFail($this->recordId());
    }
}
