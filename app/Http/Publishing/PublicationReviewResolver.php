<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Engine\Options\None;
use App\Http\Data\PublicationReviewData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The review of what each agent would get differently after publishing.
 *
 * @implements PageResolver<PublicationReviewData>
 */
final readonly class PublicationReviewResolver implements PageResolver
{
    public function __construct(private PublicationReviewReader $reviews) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PublicationReviewData
    {
        return $this->reviews->review(None::create());
    }
}
