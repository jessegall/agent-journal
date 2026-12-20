<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CommentPanelData;
use Domain\Comments\Data\PanelCommentData;
use Domain\Comments\Models\Comment;
use Illuminate\Support\Collection;

/**
 * Builds the comments that stand beside a text, without those that are dealt with.
 */
final readonly class CommentPanelBuilder
{
    /**
     * The most comments beside one text, the newest.
     */
    private const int COMMENT_LIMIT = 200;

    public function __construct(private ActorNameReader $names) {}

    /**
     * The comments on the record: each talk under the comment that starts it.
     */
    public function panelOf(RecordReference $record): CommentPanelData
    {
        $subject = $record->toText();
        $comments = Comment::query()->onRecord($subject)->lastNumbers(self::COMMENT_LIMIT)->get()->reverse()->values();

        return CommentPanelData::from([
            'comments' => $this->itemsOf($comments),
            'sendHref' => ReaderActionAddress::withoutRecord(CreateCommentCommand::class, [
                'record' => $subject,
                ...ReaderActionAddress::QUIET,
            ]),
        ]);
    }

    /**
     * The comments as the panel shows them, each talk under the comment that starts it.
     *
     * @param  Collection<int, Comment>  $comments
     * @return list<PanelCommentData>
     */
    private function itemsOf(Collection $comments): array
    {
        $names = $this->names->namesOfOwners($comments);
        $items = [];

        foreach (self::talksOf($comments->values()->all()) as $talk) {
            foreach ($talk as $comment) {
                $items[] = PanelCommentData::ofComment($comment, $names[$comment->actor_id]);
            }
        }

        return $items;
    }

    /**
     * The comments by the talk they belong to, without the talks that are dealt with.
     *
     * @param  list<Comment>  $comments
     * @return array<string, list<Comment>>
     */
    private static function talksOf(array $comments): array
    {
        $startIds = [];
        $talks = [];

        foreach ($comments as $comment) {
            $startId = $comment->startIdAmong($startIds);

            $startIds[$comment->id] = $startId;

            $talks[$startId][] = $comment;
        }

        return array_filter($talks, self::isOpen(...));
    }

    /**
     * Whether the talk is not dealt with yet.
     *
     * @param  non-empty-list<Comment>  $talk
     * @return bool
     */
    private static function isOpen(array $talk): bool
    {
        return ! $talk[0]->is_resolved;
    }
}
