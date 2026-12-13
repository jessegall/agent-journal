<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Questions\Models\Question;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the question records whose title holds the words.
 *
 * @extends RecordSearch<Question>
 */
final readonly class QuestionSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Question::query()->containingWords($words);
    }

    /**
     * @param  Question  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'questions.show', "#{$record->number} {$record->title}")->withLine($record->status->value);
    }
}
