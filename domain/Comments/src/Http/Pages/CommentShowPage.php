<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Domain\Comments\Models\Comment;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One comment beside the list. Opening it changes nothing.
 */
final class CommentShowPage extends CommentsPageLayout
{
    private const string RECORD_LABEL = 'Record';

    private const string AUTHOR_LABEL = 'Author';

    protected function selectedKey(Request $request): string|null
    {
        return $this->commentId($request);
    }

    protected function reader(Request $request): Option
    {
        $comment = $this->comments->findOrFail($this->commentId($request));
        $reader = RecordReaderData::from([
            'title' => "Comment {$comment->number}",
            'subtitle' => Optional::create(),
            'fields' => $this->fieldsOf($comment),
            'body' => $comment->text,
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The record the comment is on, and who wrote it.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Comment $comment): array
    {
        return [
            ReaderFieldData::from(['label' => self::RECORD_LABEL, 'value' => $comment->record]),
            ReaderFieldData::from(['label' => self::AUTHOR_LABEL, 'value' => $comment->actor_id]),
        ];
    }

    /**
     * The id of the comment in the address.
     */
    private function commentId(Request $request): string
    {
        return (string) $request->route('comment');
    }
}
