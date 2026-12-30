<?php

declare(strict_types=1);

namespace App\Http\Pages\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Events\PublicationStandingEvent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Publishing\Contracts\PublicationReviewReader;
use App\Http\Publishing\PublicationReviewDialog;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page that lets a user review what the agents would get differently and publish it to them.
 */
trait HasPublicationReview
{
    #[Hidden, FromContainer(PublicationReviewReader::class)]
    public PublicationReviewReader $publications;

    /**
     * The agents the page reviews; every agent unless the page names its own.
     *
     * @return Option<list<string>>
     */
    protected function reviewedActorIds(): Option
    {
        return None::create();
    }

    /**
     * Publish to the agents that are behind, which opens the review.
     *
     * @return Option<PageActionData>
     */
    #[Override]
    final protected function pendingAction(): Option
    {
        return $this->publications->pendingAction($this->reviewDialog(), $this->reviewedActorIds());
    }

    /**
     * The events after which agents are behind or up to date again.
     *
     * @return list<class-string>
     */
    #[Override]
    final protected function pendingActionReloadSignals(): array
    {
        return [PublicationStandingEvent::class];
    }

    /**
     * The dialog the review opens in.
     */
    protected function reviewDialog(): DialogReferenceData
    {
        return DialogReferenceData::to(PublicationReviewDialog::class);
    }
}
