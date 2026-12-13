<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\ModelQuery;
use App\Engine\Search\RecordSearch;
use App\Engine\Search\SearchHit;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Finds the comment records whose text holds the words.
 *
 * @extends RecordSearch<Comment>
 */
final readonly class CommentSearch extends RecordSearch
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function matching(string $words): ModelQuery
    {
        return Comment::query()->containingWords($words);
    }

    /**
     * @param  Comment  $record
     * @return SearchHit
     */
    #[Override]
    protected function hitOf(Model $record): SearchHit
    {
        return SearchHit::of($record, 'comments.show', "#{$record->number} {$record->text}");
    }
}
