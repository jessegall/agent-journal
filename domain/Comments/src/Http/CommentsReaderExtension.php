<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Comments\Attributes\CommentableRecord;
use Domain\Comments\Models\Comment;
use Override;

/**
 * The comments on a record, oldest first, and the action that comments on it, added to the record's reader; a
 * comment's own reader gets none.
 */
final readonly class CommentsReaderExtension implements ReaderExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData
    {
        if (! CommentableRecord::allows($record)) {
            return $reader;
        }

        return $this->withComments($reader, $record->toText());
    }

    /**
     * The reader with the comments on the record, when it has some.
     */
    private function withComments(RecordReaderData $reader, string $record): RecordReaderData
    {
        $lines = self::linesOn($record);

        if ($lines === []) {
            return $reader;
        }

        return $reader->withFactSection(__('comments.reader_extension.section'), $lines);
    }

    /**
     * The reader line of each comment on the record, oldest first.
     *
     * @param  string  $record
     * @return list<ReaderLineData>
     */
    private static function linesOn(string $record): array
    {
        $comments = Comment::query()->onRecord($record)->oldestNumberFirst()->get();
        $numbers = $comments->pluck('number', 'id')->all();

        return $comments->map(static fn (Comment $comment) => $comment->toReaderLine($numbers))->values()->all();
    }
}
