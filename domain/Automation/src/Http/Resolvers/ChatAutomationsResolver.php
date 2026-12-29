<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\ChatAutomationsData;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\ReachReviewReader;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Requests\ChatRequest;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the automations that stand in the chat, for its card and for the button that opens it.
 *
 * @implements PageResolver<ChatAutomationsData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatAutomationsResolver implements PageResolver, PlacedResolver
{
    /**
     * How many automations the card shows at most.
     */
    private const int SHOWN_AUTOMATIONS = 100;

    public function __construct(
        private ChatRequest $request,
        private PlaceAccessRegistry $access,
        private ReachReviewReader $reviews,
        private ChatAutomationReader $reader,
        private CurrentActor $current,
    ) {}

    #[Override]
    public function resolve(): ChatAutomationsData
    {
        $place = $this->request->place();
        $automations = $this->automationsOfChat();

        return $this->reader->dataFor($place, $automations);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * How many automations are not done, and whether one waits for the viewer. Who may only read a chat without any has
     * no button.
     */
    public function badge(): ChildCardBadgeData
    {
        $viewer = $this->current->actor();
        $canChange = $this->access->mayWrite($viewer, $this->request->place());
        $automations = $this->automationsOfChat();
        $attention = $automations->filter(self::needsSomeone(...));
        $ids = $attention->keys()->values()->all();
        $reviews = $this->reviews->reviewsFor($viewer, $ids);

        $needsViewer = $attention->contains(self::needsViewer(?, $reviews));

        return ChildCardBadgeData::from([
            'count' => $automations->filter(self::isLeft(...))->count(),
            'needsViewer' => $canChange && $needsViewer,
            'isHidden' => ! $canChange && $automations->isEmpty(),
        ]);
    }

    /**
     * Whether the automation is not done.
     */
    private static function isLeft(AutomationContract $automation): bool
    {
        return $automation->status->isNot(AutomationStatus::Done);
    }

    /**
     * Whether the automation waits for someone.
     */
    private static function needsSomeone(AutomationContract $automation): bool
    {
        return $automation->status->is(AutomationStatus::NeedsYou);
    }

    /**
     * Whether this notice is for the viewer, including a failure that has no reach review.
     *
     * @param  AutomationContract  $automation
     * @param  array<string, ReachReview>  $reviews
     * @return bool
     */
    private static function needsViewer(AutomationContract $automation, array $reviews): bool
    {
        $review = Option::fromArraysValue($reviews, $automation->id);

        return $review->map(static fn (ReachReview $one): bool => $one->mayDecline)->getOrElse(true);
    }

    /**
     * The automations that stand in the chat, the newest first.
     *
     * @return Collection<string, covariant AutomationContract>
     */
    private function automationsOfChat(): Collection
    {
        return Automation::query()
            ->offered()
            ->in($this->request->place())
            ->latest('number')
            ->limit(self::SHOWN_AUTOMATIONS)
            ->get()
            ->keyBy('id')
            ->map(static fn (Automation $automation): AutomationResource => $automation->asResource());
    }
}
