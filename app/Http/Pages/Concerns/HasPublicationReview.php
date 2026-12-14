<?php

declare(strict_types=1);

namespace App\Http\Pages\Concerns;

use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Publishing\Events\PublicationEvent;
use App\Http\Data\PageActionData;
use App\Http\Data\PageDialogData;
use App\Http\Data\PublicationReviewData;
use App\Http\Publishing\PublicationReviewReader;
use Override;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page that lets a user review what the agents would get differently and publish it to them; the page declares the
 * review prop itself.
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
        return $this->publications->pendingAction($this->reviewedActorIds(), self::reviewDialogName());
    }

    /**
     * The events after which agents are behind or up to date again.
     *
     * @return list<class-string>
     */
    #[Override]
    final protected function pendingActionEvents(): array
    {
        return [
            PublicationEvent::class,
            PresenceEvent::class,
        ];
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
