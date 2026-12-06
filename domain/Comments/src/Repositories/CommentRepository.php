<?php

declare(strict_types=1);

namespace Domain\Comments\Repositories;

use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Pages\Data\RecordCard;
use App\Records\Reads\Contracts\TextContent;
use App\Support\ActorNameRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextSelection;
use App\Support\IdListPage;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Text\Data\TextAnchor;
use App\Support\Text\Dtos\TextVersion;
use Domain\Comments\Contracts\CommentRepository as CommentResolverContract;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Data\TextCommentLocation;
use Domain\Comments\Data\TextCommentView;
use Domain\Comments\Exceptions\CommentUnavailable;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Domain\Comments\Support\CommentDetailsFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Reads comments only through their record: the record is authorized first, then only its own comments are read. A
 * list never loads the record's text; a location loads it only for a text comment.
 */
final readonly class CommentRepository implements CommentResolverContract
{
    public function __construct(
        private RecordRepository $records,
        private ActorBatchLabelProvider $labels,
        #[Resolver]
        private CommentResolver $commentResolver,
    ) {}

    public function list(RecordIdentity $target, IdListPage $page): CommentList
    {
        $record = $this->commentable($target);
        $card = $this->records->card($target);

        $comments = $this->commentsOn($record, $page)->many()->resolve();

        $shown = $comments->take($page->limit);

        $names = $this->labels->labelsFor(
            array_values($shown->map(fn (Comment $comment) => $comment->author)->all()),
        );

        return CommentList::from([
            'items' => array_values($shown->map(fn (Comment $comment) => self::viewOf($card, $comment, $names))->all()),
            'after' => $page->afterId,
            'nextAfter' => $comments->count() > $page->limit ? $shown->last()?->id : null,
        ]);
    }

    public function commentAddress(): string
    {
        return route('comments.post', absolute: false);
    }

    /**
     * @throws CommentUnavailable when the record holds no comment of that id
     */
    private function commentOn(Model $record, string $commentId): Comment
    {
        $type = $record->getMorphClass();
        $id = (string) $record->getKey();
        $unavailable = CommentUnavailable::for($commentId);

        return $this->commentResolver->onTargetWithId($type, $id, $commentId)->refusing($unavailable)->one()->resolve();
    }

    public function location(
        RecordIdentity $target,
        string $commentId,
        TextSelection $selection = new TextSelection(),
    ): RecordCommentLocation|TextCommentLocation {
        $record = $this->commentable($target);
        $comment = $this->commentOn($record, $commentId);
        $card = $this->records->card($target);

        if ($comment->anchor === null) {
            if ($selection->isOutlineOnly()) {
                return new RecordCommentLocation($card);
            }

            throw CommentUnavailable::selectionOnWholeRecord($commentId);
        }

        $anchor = $comment->anchor->text();

        $text = $this->text($record, $anchor, $target);

        $chosen = $this->chosen($selection, $anchor);

        return new TextCommentLocation($card, $anchor, MarkdownText::body($text->text)->excerpt($chosen));
    }

    /**
     * The comments on the record the page shows, one more than its limit so the page knows whether more follow.
     *
     * @return ScopedRecordSelection<Comment, CommentResolver<Comment> & RecordResolver<Comment>, CommentResolver<Option<Comment>> & OptionResolver<Comment>, CommentResolver<Collection<int, Comment>> & CollectionResolver<Comment>, CommentResolver<LengthAwarePaginator<int, Comment>> & PaginatorResolver<Comment>>
     */
    private function commentsOn(Model $record, IdListPage $page): ScopedRecordSelection
    {
        $type = $record->getMorphClass();
        $id = (string) $record->getKey();
        $limit = $page->limit + 1;

        if ($page->afterId === null) {
            return $this->commentResolver->onTarget($type, $id, $limit);
        }

        return $this->commentResolver->onTargetAfter($type, $id, $page->afterId, $limit);
    }

    private function commentable(RecordIdentity $target): Model&Commentable
    {
        $record = $this->records->requireReadable($target);

        if ($record instanceof Commentable) {
            return $record;
        }

        throw TargetNotCommentable::for($target->type);
    }

    private static function viewOf(
        RecordCard $card,
        Comment $comment,
        ActorNameRegistry $names,
    ): RecordCommentView|TextCommentView {
        // An author the journal no longer knows, such as a removed user, is still a comment's author.
        $author = $names->nameOf($comment->author) ?? 'Someone who is gone';
        $details = CommentDetailsFactory::details($comment, $author);

        if ($comment->anchor === null) {
            return new RecordCommentView($card, $details);
        }

        return new TextCommentView($card, $details, $comment->anchor->text());
    }

    private function chosen(TextSelection $selection, TextAnchor $anchor): TextSelection
    {
        if (! $selection->isOutlineOnly()) {
            return $selection;
        }

        return TextSelection::from(['firstLine' => $anchor->firstLine, 'lastLine' => $anchor->lastLine]);
    }

    private function text(mixed $record, TextAnchor $anchor, RecordIdentity $target): TextVersion
    {
        if ($record instanceof TextContent) {
            return $record->textVersion(
                $anchor->versionId,
            );
        }

        throw TargetHasNoText::for($target->type);
    }
}
