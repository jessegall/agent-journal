<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts\Concerns;

use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentPanelData;
use Domain\Comments\Events\CommentEvent;
use Domain\Comments\Support\CommentPanelBuilder;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A panel page that shows the comments on the record of its text.
 */
trait HasComments
{
    #[Hidden, FromContainer(CommentPanelBuilder::class)]
    public CommentPanelBuilder $commentPanels;

    /**
     * The comments on the record, read again after each change of one of them.
     */
    #[Computed]
    public LiveProp|CommentPanelData $comments {
        get => DataResolver::liveReadInRecord(
            fn (): CommentPanelData => $this->commentPanels->panelOf($this->commentedRecord()),
            [CommentEvent::class],
            $this->commentedRecord(),
        );
    }

    /**
     * The record the comments are on.
     */
    abstract protected function commentedRecord(): RecordReference;
}
