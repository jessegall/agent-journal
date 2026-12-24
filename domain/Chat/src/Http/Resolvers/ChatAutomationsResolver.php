<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Chat\Contracts\AutomationDraftChoices;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the automations that stand in the chat, for its card and for the button that opens it.
 *
 * @implements PageResolver<ChatAutomationsData>
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationsResolver implements AutomationDraftChoices, PageResolver, PlacedResolver
{
    /**
     * How many automations the card shows at most.
     */
    private const int SHOWN_AUTOMATIONS = 100;

    public function __construct(
        private ChatRequest $request,
        private AutomationApi $automations,
        private ChatPolicy $policy,
        private ChatAutomationReader $reader,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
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
     * {@inheritDoc}
     */
    #[Override]
    public function draftChoices(): Option
    {
        return $this->reader->draftChoices($this->request->recordId());
    }

    /**
     * How many automations are not done, and whether one waits for the viewer. Who may only read a chat without any has
     * no button.
     */
    public function badge(): ChildCardBadgeData
    {
        $canChange = $this->policy->write($this->request->place()->id);
        $automations = $this->automationsOfChat();
        $isLeft = static fn (AutomationContract $one): bool => $one->status->isNot(AutomationStatus::Done);
        $needsSomeone = static fn (AutomationContract $one): bool => $one->status->is(AutomationStatus::NeedsYou);
        $attention = $automations->filter($needsSomeone);
        $ids = $attention->keys()->values()->all();
        $reviews = $this->automations->reviewsFor($this->current->actor(), $ids);

        $needsViewer = $attention->contains(
            static fn (AutomationContract $one): bool => $reviews[$one->id]->mayDecline ?? true,
        );

        return new ChildCardBadgeData(
            $automations->filter($isLeft)->count(),
            $canChange && $needsViewer,
            ! $canChange && $automations->isEmpty(),
        );
    }

    /**
     * The automations that stand in the chat, the newest first.
     *
     * @return Collection<string, covariant AutomationContract>
     */
    private function automationsOfChat(): Collection
    {
        $filters = AutomationFilters::all()->in($this->request->place());

        return $this->automations->findMany($filters->limit(self::SHOWN_AUTOMATIONS));
    }
}
