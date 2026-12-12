<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Comments\Models\Comment;
use Override;

/**
 * Finds the comment records whose text holds the words.
 */
final readonly class CommentSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Comment::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes a search hit of a comment, with its number and text.
     */
    private static function hitOf(Comment $comment): SearchHit
    {
        return SearchHit::of($comment, 'comments.show', "#{$comment->number} {$comment->text}");
    }
}
