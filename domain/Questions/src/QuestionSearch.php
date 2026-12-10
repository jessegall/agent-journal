<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Questions\Models\Question;
use PhpOption\Some;

/**
 * Finds the question records whose title holds the words.
 */
final readonly class QuestionSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $questionRecords = Question::query()->matching($words)->limit($limit)->get();

        return array_values($questionRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a question.
     */
    private static function hitOf(Question $question): SearchHit
    {
        return new SearchHit(RecordReference::of($question), "#{$question->number} {$question->title}", Some::create($question->status->value));
    }
}
