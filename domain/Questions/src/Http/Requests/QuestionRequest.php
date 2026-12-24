<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Questions\Models\Question;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of a page about one question.
 */
#[Scoped]
class QuestionRequest extends RecordRequest
{
    /**
     * The question the address names; not found when it does not exist.
     */
    #[Override]
    public function record(): Question
    {
        return once(fn (): Question => Question::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the question's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'question';
    }
}
