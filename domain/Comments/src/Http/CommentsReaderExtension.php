<?php

declare(strict_types=1);

namespace Domain\Comments\Http;

use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReaderExtension;
use Domain\Comments\Attributes\CommentableRecord;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Models\Comment;
use Override;

/**
 * The newest comments on a record, oldest of them first, with how many there are in all, added to the record's reader; a
 * comment's own reader gets none.
 */
final readonly class CommentsReaderExtension implements ReaderExtension
{
    /**
     * The shown maximum.
     */
    private const int SHOWN_MAXIMUM = 20;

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
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(RecordReference $record): array
    {
        if (CommentableRecord::allows($record)) {
            return [
                CommentEvent::class,
            ];
        }

        return [];
    }

    /**
     * The reader with the newest comments on the record, when it has some, and how many there are in all.
     */
    private function withComments(RecordReaderData $reader, string $record): RecordReaderData
    {
        $total = Comment::query()->onRecord($record)->count();

        if ($total === 0) {
            return $reader;
        }

        $newest = Comment::query()->onRecord($record)->lastNumbers(self::SHOWN_MAXIMUM)->get()->reverse()->values();
        $lines = self::linesOf($record, $newest->values()->all());
        $older = $total - $newest->count();

        if ($older > 0) {
            array_unshift($lines, ReaderLineData::from(['text' => trans_choice('comments.reader_extension.older', $older, ['count' => $older])]));
        }

        return $reader->withTotalFactSection(__('comments.reader_extension.section'), $lines, $total);
    }

    /**
     * The reader line of each comment, with the numbers of the comments they answer read together.
     *
     * @param  string  $record
     * @param  list<Comment>  $comments
     * @return list<ReaderLineData>
     */
    private static function linesOf(string $record, array $comments): array
    {
        $numbers = self::numbersOf($record, $comments);

        return array_map(static fn (Comment $comment): ReaderLineData => $comment->toReaderLine($numbers), $comments);
    }

    /**
     * The numbers, by id, of the comments shown and of those they answer on the same record.
     *
     * @param  string  $record
     * @param  list<Comment>  $comments
     * @return array<string, int>
     */
    private static function numbersOf(string $record, array $comments): array
    {
        $shown = [];
        $repliedIds = [];

        foreach ($comments as $comment) {
            $shown[$comment->id] = $comment->number;

            foreach ($comment->replies_to_comment_id as $repliedId) {
                $repliedIds[] = $repliedId;
            }
        }

        $replied = Comment::query()->onRecord($record)->whereKey($repliedIds)->pluck('number', 'id')->all();

        return [
            ...$replied,
            ...$shown,
        ];
    }
}
