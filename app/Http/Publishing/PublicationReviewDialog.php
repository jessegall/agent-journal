<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Http\Data\PublicationReviewData;
use App\Http\Dialogs\Contracts\PageDialog;
use Override;

/**
 * What every agent that started before would get differently, with Publish to them.
 */
final readonly class PublicationReviewDialog implements PageDialog
{
    public function __construct(private Contracts\PublicationReviewReader $reviews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): PublicationReviewData
    {
        return $this->reviews->review();
    }
}
