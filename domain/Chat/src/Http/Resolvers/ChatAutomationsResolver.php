<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationsApi;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\TriggerType;
use Domain\Chat\Contracts\AutomationDraftChoices;
use Domain\Chat\Data\ChatAutomationActionData;
use Domain\Chat\Data\ChatAutomationChoicesData;
use Domain\Chat\Data\ChatAutomationData;
use Domain\Chat\Data\ChatAutomationPlaceData;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Data\ChatAutomationSpeakerData;
use Domain\Chat\Data\ChatAutomationTriggerData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the automations that stand in the chat, for its card and for the button that opens it.
 *
 * @implements PageResolver<ChatAutomationsData>
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationsResolver implements AutomationDraftChoices, PageResolver
{
    /**
     * How many automations the card shows at most.
     */
    private const int SHOWN_AUTOMATIONS = 100;

    public function __construct(
        private ChatRequest $request,
        private AutomationsApi $automations,
        private ChatPolicy $policy,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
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
        $actions = $this->automations->actions();
        $memberIds = $this->inboxes->memberActorIds($place->id);
        $viewer = $this->current->actor();
        $canChange = $this->policy->write($place->id);
        $destinations = $canChange ? $this->placeChoices(InboxFilters::writableBy($viewer), $place->id) : [];
        $sources = $canChange ? $this->placeChoices(InboxFilters::forActor($viewer), $place->id) : [];
        $ids = array_values($automations->keys()->all());
        $reviews = $this->automations->reviewsFor($viewer, $ids);
        $names = $this->names->namesOf([...$memberIds, ...self::speakersIn($automations)]);
        $items = [];

        foreach ($automations as $automation) {
            $action = Option::fromArraysValue($actions, $automation->action->key);

            $review = Option::fromArraysValue($reviews, $automation->id);
            $items[] = $this->itemOf($automation, $names, $action, $review);
        }

        return new ChatAutomationsData(
            $items,
            self::choicesOf($actions),
            self::speakersOf($memberIds, $names),
            $canChange,
            $place->toText(),
            ReaderActionAddress::withoutRecord(CreateAutomationCommand::class),
            $destinations,
            $sources,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function draftChoices(): Option
    {
        $inboxId = $this->request->recordId();

        if (! $this->policy->write($inboxId)) {
            return new None();
        }

        $actions = array_keys($this->automations->actions());
        $memberIds = $this->inboxes->memberActorIds($inboxId);
        $names = $this->names->namesOf($memberIds);
        $speakers = self::speakersOf($memberIds, $names);

        return new Some(new ChatAutomationChoicesData($actions, $speakers));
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
        $ids = array_values($attention->keys()->all());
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

    /**
     * What the form lets someone choose from.
     *
     * @param  array<string, ActionDescriptionData>  $actions
     * @return list<ChatAutomationActionData>
     */
    private static function choicesOf(array $actions): array
    {
        $choices = [];

        foreach ($actions as $key => $action) {
            $choices[] = new ChatAutomationActionData($key, $action->label, $action->needsText);
        }

        return $choices;
    }

    /**
     * The viewer's eligible chats besides the home.
     *
     * @return list<ChatAutomationPlaceData>
     */
    private function placeChoices(InboxFilters $filters, string $home): array
    {
        return $this->inboxes->findMany($filters->except($home))->map(self::placeOf(...))->values()->all();
    }

    /** The label and id of a chat already known to be readable. */
    private static function placeOf(InboxContract $inbox): ChatAutomationPlaceData
    {
        return new ChatAutomationPlaceData($inbox->id, $inbox->label);
    }

    /**
     * An additional chat only when the viewer may see it.
     *
     * @param  Option<string>  $id
     * @return Option<ChatAutomationPlaceData>
     */
    private function visiblePlace(Option $id): Option
    {
        return $id->filter($this->policy->view(...))->flatMap($this->inboxes->findById(...))->map(self::placeOf(...));
    }

    /**
     * The members of the chat, each as a choice.
     *
     * @param  list<string>  $memberIds
     * @param  array<string, string>  $names
     * @return list<ChatAutomationSpeakerData>
     */
    private static function speakersOf(array $memberIds, array $names): array
    {
        return array_map(
            static fn (string $id): ChatAutomationSpeakerData => new ChatAutomationSpeakerData($id, $names[$id] ?? $id),
            $memberIds,
        );
    }

    /**
     * The ids of those whose words the automations wait for, who may have left the chat.
     *
     * @param  Collection<string, covariant AutomationContract>  $automations
     * @return list<string>
     */
    private static function speakersIn(Collection $automations): array
    {
        $ids = [];

        foreach ($automations as $automation) {
            array_push($ids, ...$automation->trigger->said()->flatMap(
                static fn (SaidTriggerData $said): Option => $said->actorId,
            ));
        }

        return $ids;
    }

    /**
     * What the automation waits for.
     *
     * @param  AutomationContract  $automation
     * @param  array<string, string>  $names
     * @return ChatAutomationTriggerData
     */
    private static function triggerOf(AutomationContract $automation, array $names): ChatAutomationTriggerData
    {
        return $automation->trigger->said()
            ->map(ChatAutomationTriggerData::ofWords(?, $names))
            ->getOrCall(static fn () => ChatAutomationTriggerData::ofTime($automation->trigger->time()->get()));
    }

    /**
     * The automation as a row.
     *
     * @param  AutomationContract  $automation
     * @param  array<string, string>  $names  the name of each actor by its id
     * @param  Option<ActionDescriptionData>  $action  none while its domain is off
     * @param  Option<ReachReview>  $review
     * @return ChatAutomationData
     */
    private function itemOf(
        AutomationContract $automation,
        array $names,
        Option $action,
        Option $review,
    ): ChatAutomationData {
        $isOn = $automation->status->is(AutomationStatus::On);
        $sourceId = $automation->trigger->said()->flatMap(static fn (SaidTriggerData $said): Option => $said->source);
        $destinationId = Option::fromArraysValue($automation->action->input, 'to');
        $source = $this->visiblePlace($sourceId);
        $destination = $this->visiblePlace($destinationId);
        $restricted = ($sourceId->isDefined() && $source->isEmpty())
            || ($destinationId->isDefined() && $destination->isEmpty());
        $title = $restricted ? __('automation.restricted') : $automation->title;
        $trigger = $restricted
            ? new ChatAutomationTriggerData(TriggerType::Time)
            : self::triggerOf($automation, $names);
        $label = $action->map(static fn (ActionDescriptionData $one): string => $one->label)
            ->getOrElse(__('chat.automations.action_gone'));
        $text = $restricted ? new None() : Option::fromArraysValue($automation->action->input, 'text');
        $actionLabel = $restricted ? '' : $label;
        $actionKey = $restricted ? '' : $automation->action->key;
        $recipient = $action
            ->filter(static fn (ActionDescriptionData $one): bool => $one->namesRecipient)
            ->flatMap(static fn (): Option => Option::fromArraysValue($names, $automation->action->recipientId));

        $isOver = $automation->trigger->time()
            ->filter(static fn (TimeTriggerData $time): bool => ! $time->isRepeating() && $time->moment()->isPast())
            ->isDefined();
        $hasUsedOnce = $automation->limit->is(Limit::Once) && $automation->lastRunAt->isDefined();

        return new ChatAutomationData(
            id: $automation->id,
            title: $title,
            status: $automation->status->label(),
            isOn: $isOn,
            needsSomeone: $automation->status->is(AutomationStatus::NeedsYou),
            nextAt: $restricted
                ? new None()
                : $automation->nextAt->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
            trigger: $trigger,
            actionKey: $actionKey,
            actionLabel: $actionLabel,
            text: $text,
            version: $automation->version,
            limit: $restricted ? Limit::None : $automation->limit,
            historyVersion: $restricted ? 0 : $automation->historyVersion,
            updateHref: ReaderActionAddress::of(UpdateAutomationCommand::class, $automation->id),
            switch: Option::when(
                ! $restricted && $review->isEmpty() && ($isOn || (! $isOver && ! $hasUsedOnce)),
                static fn (): PageActionData => self::switchOf($automation, ! $isOn),
            ),
            delete: PageActionData::deleteThrough(
                DeleteAutomationCommand::class,
                $automation->id,
                __('chat.automations.delete_question', ['title' => $title]),
                __('chat.automations.deleted'),
            ),
            restricted: $restricted,
            hasReview: $review->isDefined(),
            source: $restricted ? new None() : $source,
            destination: $restricted ? new None() : $destination,
            approve: $review->filter(static fn (ReachReview $one): bool => $one->mayApprove)
                ->map(static fn (): PageActionData => self::decisionOf($automation, true)),
            decline: $review->filter(static fn (ReachReview $one): bool => $one->mayDecline)
                ->map(static fn (): PageActionData => self::decisionOf($automation, false)),
            recipient: $restricted ? new None() : $recipient,
        );
    }

    /** One answer to the current request, for the responsible user. */
    private static function decisionOf(AutomationContract $automation, bool $approved): PageActionData
    {
        $label = $approved ? __('chat.automations.approve') : __('chat.automations.decline');

        return PageActionData::ofCommand(
            $label,
            DecideAutomationReachCommand::class,
            $automation->id,
            ['version' => $automation->version, 'approved' => (int) $approved],
        );
    }

    /**
     * The action that turns the automation on or off, from the version the row shows.
     */
    private static function switchOf(AutomationContract $automation, bool $isOn): PageActionData
    {
        $label = $isOn ? __('chat.automations.turn_on') : __('chat.automations.turn_off');

        return PageActionData::ofCommand(
            $label,
            SwitchAutomationCommand::class,
            $automation->id,
            [
                'isOn' => (int) $isOn,
                'version' => $automation->version,
            ],
        );
    }
}
