<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use PhpOption\Option;
use App\Models\Support\Contracts\LockingModel;
use App\Records\Contracts\Commentable;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Pages\Data\RecordCard;
use App\Records\Reads\Contracts\TextContent;
use App\Resolvers\Actors\ActorNameResolver;
use App\Support\ActorNameRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Data\TextSelection;
use App\Support\IdListPage;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\ScopedRecordSelection;
use App\Support\Text\Dtos\TextVersion;
use Domain\Comments\Contracts\CommentSource as CommentSourceContract;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Data\TextCommentLocation;
use Domain\Comments\Data\TextCommentView;
use Domain\Comments\Exceptions\CommentUnavailable;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads comments only through their record: the record is authorized first, then only its own comments are read. A
 * list never loads the record's text; a location loads it only for a text comment.
 */
final readonly class CommentSource implements CommentSourceContract
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private CommentResolver $comment,

        // ----------[ Dependencies ]----------

        private RecordRepository $records,

    ) {}

    public function list(RecordIdentity $target, IdListPage $page): CommentList
    {
        $record = $this->commentable($target);
        $card = $this->records->card($target);

        $comments = $this->commentsOn($record, $page)->many()->resolve();

        $shown = $comments->take($page->limit);

        $names = ActorNameResolver::of(
            [...$shown->map(fn (Comment $comment) => $comment->author)],
        )->resolve();

        return CommentList::from([
            'items' => [...$shown->map(fn (Comment $comment) => self::viewOf($card, $comment, $names))],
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

        $found = $this->comment->onTargetWithId($type, $id, $commentId)->refusing($unavailable);

        return $found->one()->resolve();
    }

    public function location(
        RecordIdentity $target,
        string $commentId,
        TextSelection $selection = new TextSelection(),
    ): RecordCommentLocation|TextCommentLocation {
        $record = $this->commentable($target);
        $anchor = $this->commentOn($record, $commentId)->textAnchor();
        $card = $this->records->card($target);

        if ($anchor === null) {
            return self::wholeRecordLocation($card, $selection, $commentId);
        }

        return $this->textLocation($record, $anchor, $target, $card, $selection);
    }

    /**
     * Where a comment on the whole record stands: the record itself, which has no part to select.
     *
     * @throws CommentUnavailable when a part is selected
     */
    private static function wholeRecordLocation(
        RecordCard $card,
        TextSelection $selection,
        string $commentId,
    ): RecordCommentLocation {
        if (! $selection->isOutlineOnly()) {
            throw CommentUnavailable::selectionOnWholeRecord($commentId);
        }

        return new RecordCommentLocation($card);
    }

    /**
     * Where a comment on a part of the text stands: the part of the version it was made on, or the part selected.
     */
    private function textLocation(
        Model $record,
        TextAnchor $anchor,
        RecordIdentity $target,
        RecordCard $card,
        TextSelection $selection,
    ): TextCommentLocation {
        $text = $this->text($record, $anchor, $target);
        $selected = $this->selected($selection, $anchor);
        $excerpt = MarkdownText::body($text->text)->excerpt($selected);

        return new TextCommentLocation($card, $anchor, $excerpt);
    }

    /**
     * The comments on the record the page shows, one more than its limit so the page knows whether more follow.
     *
     * @return ScopedRecordSelection<Comment>
     */
    private function commentsOn(Model $record, IdListPage $page): ScopedRecordSelection
    {
        $type = $record->getMorphClass();
        $id = (string) $record->getKey();
        $limit = $page->limit + 1;

        if ($page->afterId === null) {
            return $this->comment->onTarget($type, $id, $limit);
        }

        return $this->comment->onTargetAfter($type, $id, $page->afterId, $limit);
    }

    private function commentable(RecordIdentity $target): Model&Commentable
    {
        $record = $this->records->requireReadable($target);

        if ($this->isCommentable($record)) {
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
        $resource = $comment->asResource();
        $author = $names->nameOf($resource->author) ?? 'Someone who is gone';
        $details = CommentDetailsFactory::details($resource, $author);

        $anchor = Option::fromValue($comment->anchor);

        if ($anchor->isEmpty()) {
            return new RecordCommentView($card, $details);
        }

        $anchorText = $anchor->get()->asResource()->anchorText;

        return new TextCommentView($card, $details, $anchorText);
    }

    private function selected(TextSelection $selection, TextAnchor $anchor): TextSelection
    {
        if (! $selection->isOutlineOnly()) {
            return $selection;
        }

        return TextSelection::from(['firstLine' => $anchor->firstLine, 'lastLine' => $anchor->lastLine]);
    }

    private function text(mixed $record, TextAnchor $anchor, RecordIdentity $target): TextVersion
    {
        if ($this->isTextContent($record)) {
            return $record->textVersion(
                $anchor->versionId,
            );
        }

        throw TargetHasNoText::for($target->type);
    }

    /**
     * @phpstan-assert-if-true Commentable $record
     */
    private function isCommentable(
        Model&LockingModel $record,
    ): bool {
        return $record instanceof Commentable;
    }

    /**
     * @phpstan-assert-if-true TextContent $record
     */
    private function isTextContent(mixed $record): bool
    {
        return $record instanceof TextContent;
    }
}
