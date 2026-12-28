<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Records\RecordReference;
use Domain\Comments\Models\Comment;

/**
 * The comments on a record by the talk they belong to: a comment with its answers, the oldest first.
 */
final readonly class CommentTalks
{
    /**
     * The most comments read for one record, the newest.
     */
    private const int COMMENT_LIMIT = 200;

    /**
     * @param  list<non-empty-list<Comment>>  $talks
     */
    private function __construct(private array $talks) {}

    /**
     * The talks on the record, the oldest first.
     */
    public static function onRecord(RecordReference $record): self
    {
        $comments = Comment::query()
            ->onRecord($record->toText())
            ->with('receipts')
            ->lastNumbers(self::COMMENT_LIMIT)
            ->get()
            ->reverse();

        $startIds = [];
        $talks = [];

        foreach ($comments as $comment) {
            $startId = $comment->startIdAmong($startIds);

            $startIds[$comment->id] = $startId;

            $talks[$startId][] = $comment;
        }

        return new self(array_values($talks));
    }

    /**
     * Whether an answer to the comment is still due: its talk is not dealt with, and nobody but its writer wrote in it
     * since.
     */
    public static function awaitsAnswer(Comment $comment): bool
    {
        $talk = self::completeTalkOf($comment);

        if ($talk[0]->is_resolved) {
            return false;
        }

        return array_all(
            $talk,
            static fn (Comment $one): bool => $one->number <= $comment->number || $one->actor_id === $comment->actor_id,
        );
    }

    /**
     * The talk the comment stands in, the one that starts it first; the comment alone when its talk is too long ago.
     *
     * @param  Comment  $comment
     * @return non-empty-list<Comment>
     */
    public static function talkOf(Comment $comment): array
    {
        $record = RecordReference::fromText($comment->record);

        foreach (self::onRecord($record)->talks as $talk) {
            if (in_array($comment->id, array_column($talk, 'id'), true)) {
                return $talk;
            }
        }

        return [$comment];
    }

    /**
     * The complete talk the comment stands in, including its start and every reply below it.
     *
     * @param  Comment  $comment
     * @return non-empty-list<Comment>
     */
    private static function completeTalkOf(Comment $comment): array
    {
        $start = $comment;

        while ($start->parent_comment_id->isDefined()) {
            $start = $start->parentComment()->firstOrFail();
        }

        $talk = [$start];
        $parentIds = [$start->id];

        while ($parentIds !== []) {
            $replies = Comment::query()
                ->where('record', $start->record)
                ->whereIn('parent_comment_id', $parentIds)
                ->oldest('number')
                ->get();

            $talk = [...$talk, ...$replies];
            $parentIds = $replies->modelKeys();
        }

        return $talk;
    }

    /**
     * Every talk.
     *
     * @return list<non-empty-list<Comment>>
     */
    public function all(): array
    {
        return $this->talks;
    }

    /**
     * Those of the talks that are about a message of a chat.
     */
    public function onMessages(): self
    {
        $talks = array_filter($this->talks, static fn (array $talk): bool => $talk[0]->message_id->isDefined());

        return new self(array_values($talks));
    }

    /**
     * The talks that are not dealt with yet.
     *
     * @return list<non-empty-list<Comment>>
     */
    public function open(): array
    {
        return array_values(array_filter($this->talks, static fn (array $talk): bool => ! $talk[0]->is_resolved));
    }
}
