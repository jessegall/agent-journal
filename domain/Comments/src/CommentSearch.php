<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Comments\Models\Comment;
use PhpOption\None;

/**
 * Finds the comment records whose text holds the words.
 */
final readonly class CommentSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $commentRecords = Comment::query()->containingWords($words)->limit($limit)->get();

        return array_values($commentRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes a search hit of a comment, with its number and text.
     */
    private static function hitOf(Comment $comment): SearchHit
    {
        $address = route('comments.show', $comment->id);
        $record = RecordReference::of($comment);

        return new SearchHit(
            $record,
            "#{$comment->number} {$comment->text}",
            None::create(),
            $address,
        );
    }
}
