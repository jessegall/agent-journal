<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\DeleteAutomation\DeleteAutomationCommand;
use Domain\Automation\Commands\SwitchAutomation\SwitchAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Contracts\AutomationsApi;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\RunStatus;
use Domain\Chat\Data\ChatAutomationActionData;
use Domain\Chat\Data\ChatAutomationData;
use Domain\Chat\Data\ChatAutomationRunData;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Policies\ChatPolicy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the automations that stand in the chat, for its card and for the button that opens it.
 *
 * @implements PageResolver<ChatAutomationsData>
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ChatAutomationsResolver implements PageResolver
{
    /**
     * How many runs a row shows at most.
     */
    private const int SHOWN_RUNS = 5;

    /**
     * How many automations the card shows at most.
     */
    private const int SHOWN_AUTOMATIONS = 100;

    public function __construct(
        private ChatRequest $request,
        private AutomationsApi $automations,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatAutomationsData
    {
        $place = $this->request->place();
        $automations = $this->automationsOfChat();
        $runs = $this->automations->newestRunsOf($automations->keys()->all(), self::SHOWN_RUNS);
        $actions = $this->automations->actions();
        $items = [];

        foreach ($automations as $automation) {
            $action = Option::fromArraysValue($actions, $automation->action->key);

            $items[] = self::itemOf($automation, $runs[$automation->id], $action);
        }

        return new ChatAutomationsData(
            $items,
            self::choicesOf($actions),
            $this->policy->write($place->id),
            $place->toText(),
            ReaderActionAddress::withoutRecord(CreateAutomationCommand::class),
        );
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

        return new ChildCardBadgeData(
            $automations->filter($isLeft)->count(),
            $canChange && $automations->contains($needsSomeone),
            ! $canChange && $automations->isEmpty(),
        );
    }

    /**
     * The automations that stand in the chat, the newest first.
     *
     * @return Collection<string, AutomationContract>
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
     * The automation as a row.
     *
     * @param  AutomationContract  $automation
     * @param  list<AutomationRunContract>  $runs
     * @param  Option<ActionDescriptionData>  $action  none while its domain is off
     * @return ChatAutomationData
     */
    private static function itemOf(
        AutomationContract $automation,
        array $runs,
        Option $action = new None(),
    ): ChatAutomationData {
        $isOn = $automation->status->is(AutomationStatus::On);

        $doneLabel = $action
            ->map(static fn (ActionDescriptionData $one): string => $one->doneLabel)
            ->getOrElse(RunStatus::Succeeded->label());

        return new ChatAutomationData(
            id: $automation->id,
            title: $automation->title,
            status: $automation->status->label(),
            isOn: $isOn,
            needsSomeone: $automation->status->is(AutomationStatus::NeedsYou),
            nextAt: $automation->nextAt->map(static fn (string $at): string => Carbon::parse($at)->toIso8601String()),
            localTime: $automation->trigger->localTime,
            timezone: $automation->trigger->timezone,
            repeat: $automation->trigger->repeat,
            actionKey: $automation->action->key,
            actionLabel: $action
                ->map(static fn (ActionDescriptionData $one): string => $one->label)
                ->getOrElse(__('chat.automations.action_gone')),
            text: Option::fromArraysValue($automation->action->input, 'text'),
            version: $automation->version,
            runs: array_map(ChatAutomationRunData::ofRun(?, $doneLabel), $runs),
            updateHref: ReaderActionAddress::of(UpdateAutomationCommand::class, $automation->id),
            switch: Option::when(
                $isOn || $automation->trigger->isRepeating() || $automation->trigger->moment()->isFuture(),
                static fn (): PageActionData => self::switchOf($automation, ! $isOn),
            ),
            delete: PageActionData::deleteThrough(
                DeleteAutomationCommand::class,
                $automation->id,
                __('chat.automations.delete_question', ['title' => $automation->title]),
                __('chat.automations.deleted'),
            ),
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
