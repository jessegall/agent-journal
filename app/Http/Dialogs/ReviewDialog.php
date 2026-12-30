<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Data\PublicationReviewData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * A dialog that shows what agents would get differently, with Publish to them.
 */
#[DialogComponent('components/publishing/PublicationReviewDialog')]
abstract readonly class ReviewDialog implements PageDialog
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    abstract public function content(): PublicationReviewData;
}
