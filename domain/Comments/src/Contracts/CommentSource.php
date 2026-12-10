<?php

declare(strict_types=1);

namespace Domain\Comments\Contracts;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Data\TextSelection;
use App\Deprecated\Support\IdListPage;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\TextCommentLocation;

/**
 * Reads the comments of a record the caller may read: a page of them, or where one of them points.
 *
 * @deprecated
 */
interface CommentSource
{
    /**
     * One page of the record's comments.
     */
    public function list(RecordIdentity $target, IdListPage $page): CommentList;

    /**
     * The anchored comments of the record the lookup names, each on the revision it is asked for: a comment that is
     * not on the record, has no anchor or is anchored to another revision is left out. At most one lookup is read.
     *
     * @param  array<string, string>  $revisionsByCommentId
     */
    public function anchored(RecordIdentity $target, array $revisionsByCommentId): CommentList;

    /**
     * The address a user's comment on a record is posted to.
     */
    public function commentAddress(): string;

    /**
     * Where the comment sits in the record: on the whole record, or on the text the selection marks.
     */
    public function location(
        RecordIdentity $target,
        string $commentId,
        TextSelection $selection = new TextSelection(),
    ): RecordCommentLocation|TextCommentLocation;
}
