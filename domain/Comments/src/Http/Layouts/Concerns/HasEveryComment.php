<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts\Concerns;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\RecordCommentsData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Support\CommentPanelBuilder;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that shows every comment on a record as a section, those that are dealt with too.
 */
trait HasEveryComment
{
    #[Hidden, FromContainer(CommentPanelBuilder::class)]
    public CommentPanelBuilder $commentPanels;

    /**
     * Every comment on the record, with the field for a new one.
     */
    #[Computed]
    public LiveProp|ClosureLazy|RecordCommentsData $comments {
        get => DataResolver::liveReadInRecord(
            fn (): RecordCommentsData => RecordCommentsData::ofPanel(
                $this->commentPanels->fullPanelOf($this->commentedRecord()),
            ),
            [CommentEvent::class],
            $this->commentedRecord(),
        );
    }

    /**
     * The record the comments are on.
     */
    abstract protected function commentedRecord(): RecordReference;
}
