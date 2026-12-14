<?php

declare(strict_types=1);

namespace App\Http\Pages\Concerns;

use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use App\Http\Data\PublicationReviewData;

/**
 * A page that lets a user review what the agents would get differently and publish it to them; the page declares the
 * review prop itself.
 */
trait HasPublicationReview
{
    /**
     * The action that opens the review.
     */
    protected function reviewAction(): PageActionData
    {
        return PageActionData::dialog(__('core.publishing.review.action'), self::reviewDialogName());
    }

    /**
     * The dialog the review opens in.
     */
    protected function reviewDialog(): PageDialogData
    {
        return PublicationReviewData::pageDialog(self::reviewDialogName());
    }

    /**
     * The name the review's dialog opens by.
     */
    private static function reviewDialogName(): string
    {
        return 'publishing.review';
    }
}
