<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Questions\Models\Question;
use Override;

/**
 * Finds the question records whose title holds the words.
 */
final readonly class QuestionSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Question::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes the search hit for a question.
     */
    private static function hitOf(Question $question): SearchHit
    {
        return SearchHit::of($question, 'questions.show', "#{$question->number} {$question->title}")->withLine($question->status->value);
    }
}
