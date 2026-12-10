<?php

declare(strict_types=1);

namespace Domain\Comments\Support;

use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Records\Contracts\Commentable;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\TargetHasNoText;
use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Records\Reads\Contracts\TextContent;
use App\Deprecated\Resolvers\Actors\ActorNameResolver;
use App\Deprecated\Support\ActorNameRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Data\TextSelection;
use App\Deprecated\Support\IdListPage;
use App\Deprecated\Support\MarkdownText;
use App\Deprecated\Support\Text\Dtos\TextVersion;
use Domain\Comments\Contracts\CommentSource as CommentSourceContract;
use Domain\Comments\Data\CommentDetail;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Data\TextAnchor;
use Domain\Comments\Data\TextCommentLocation;
use Domain\Comments\Data\TextCommentView;
use Domain\Comments\Exceptions\CommentUnavailable;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Http\Resolvers\CommentPageResolver;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * Reads comments only through their record: the record is authorized first, then only its own comments are read. A
 * list never loads the record's text; a location loads it only for a text comment.
 *
 * @deprecated
 */
final readonly class CommentSource implements CommentSourceContract
{
    /**
     * The most anchors one lookup reads.
     */
    private const int ANCHOR_LOOKUP_LIMIT = 1;

    public function __construct(

        private RecordRegistry $records,

    ) {}

    public function list(RecordIdentity $target, IdListPage $page): CommentList
    {
        $record = $this->commentable($target);
        $card = $this->records->card($target);

        $comments = CommentPageResolver::of($target, $page)->resolve();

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

    public function anchored(RecordIdentity $target, array $revisionsByCommentId): CommentList
    {
        $this->commentable($target);
        $card = $this->records->card($target);
        $found = [];

        foreach (array_slice($revisionsByCommentId, 0, self::ANCHOR_LOOKUP_LIMIT, true) as $commentId => $revision) {
            $comment = $this->anchoredComment($target, (string) $commentId, $revision);

            if ($comment !== null) {
                $found[] = $comment;
            }
        }

        $names = ActorNameResolver::of([...array_map(fn (Comment $comment) => $comment->author, $found)])->resolve();

        return CommentList::from([
            'items' => array_map(fn (Comment $comment) => self::viewOf($card, $comment, $names), $found),
        ]);
    }

    public function commentAddress(): string
    {
        return route('comments.post', absolute: false);
    }

    private function anchoredComment(RecordIdentity $target, string $commentId, string $revision): Comment|null
    {
        $found = CommentResolver::option($commentId)->resolve();
        $comment = $found->filter(static fn (Comment $comment) => $comment->isOn($target))->getOrElse(null);

        if ($comment === null) {
            return null;
        }

        $anchor = $comment->loadMissing('anchor')->textAnchor();

        if ($anchor === null || $anchor->versionId !== $revision) {
            return null;
        }

        return $comment;
    }

    /**
     * @throws CommentUnavailable when the record holds no comment of that id
     */
    private function commentOn(Model $record, string $commentId): Comment
    {
        $target = new RecordIdentity($record->getMorphClass(), (string) $record->getKey());
        $unavailable = CommentUnavailable::for($commentId);
        $found = CommentResolver::option($commentId)->resolve();
        $comment = $found->filter(static fn (Comment $comment) => $comment->isOn($target))->getOrThrow($unavailable);

        return $comment->loadMissing('anchor');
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
            return RecordCommentLocation::wholeRecordLocation($card, $selection, $commentId);
        }

        return $this->textLocation($record, $anchor, $target, $card, $selection);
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
        $details = CommentDetail::ofComment($resource, $author);

        $anchor = Option::fromValue($comment->anchor);

        if ($anchor->isEmpty()) {
            return new RecordCommentView($card, $details);
        }

        $anchorText = $anchor->get()->asResource()->anchorText;

        return new TextCommentView($card, $details, $anchorText);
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

    private function selected(TextSelection $selection, TextAnchor $anchor): TextSelection
    {
        if (! $selection->isOutlineOnly()) {
            return $selection;
        }

        return TextSelection::from(['firstLine' => $anchor->firstLine, 'lastLine' => $anchor->lastLine]);
    }
}
