<?php

declare(strict_types=1);

namespace Domain\Comments\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Support\Data\RecordIdentity;

/**
 * A comment was left on a record. It carries no body or quote: a listener reads the comment if it may.
 *
 * @deprecated
 */
final readonly class CommentPosted implements ClientUpdate, CommentEvent, ListSubjectFact
{
    public function __construct(public string $commentId, public RecordIdentity $target) {}

    /**
     * The comments of the thread the comment joined.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Comments);
    }
}
