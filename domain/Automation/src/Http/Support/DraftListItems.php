<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGaps;
use Domain\Automation\Support\TriggerRegistry;

/**
 * The drafts a viewer may see, as the group on top of the list of automations.
 */
final readonly class DraftListItems
{
    /**
     * The key of the group.
     */
    public const string SECTION = 'drafts';

    public function __construct(
        private AutomationHomePages $homes,
        private AutomationAccess $access,
        private AutomationDraftReader $reader,
        private DraftGaps $gaps,
        private ActionRegistry $actions,
        private TriggerRegistry $triggers,
        private ActorNameReader $names,
    ) {}

    /**
     * The drafts in the chats the viewer may read, or in the chosen one of them, the last changed first.
     *
     * @param  Actor  $viewer
     * @param  Option<string>  $chosen  the one place to show the drafts of
     * @return list<AutomationListItemData>
     */
    public function of(Actor $viewer, Option $chosen): array
    {
        $places = AutomationDraft::query()->distinct()->pluck('place')->map(strval(...))->values()->all();
        $visible = array_keys($this->homes->visiblePlaces($viewer, $places));
        $isShown = static fn (string $place): bool => $chosen->reject($place)->isEmpty();
        $shown = array_values(array_filter($visible, $isShown));
        $drafts = AutomationDraft::query()->whereIn('place', $shown)->latest('updated_at')->latest('id')->get();

        return $drafts->map($this->itemOf($viewer, ?))->values()->all();
    }

    /**
     * The draft with what is left of it.
     */
    private function itemOf(Actor $viewer, AutomationDraft $draft): AutomationListItemData
    {
        $definition = $draft->definition();
        $isReadable = $this->access->mayReadDefinition($viewer, $definition);
        $gaps = $this->gaps->in($definition, $draft->homeReference());
        $left = count($gaps);

        $item = new AutomationListItemData(
            $draft->id,
            $isReadable ? $this->reader->shownName($definition) : __('automation.restricted'),
            $isReadable ? $this->waitsFor($definition, $gaps) : new None(),
            $isReadable ? $this->actionLabelOf($definition) : new None(),
            $this->iconOf($definition),
            route('automation_drafts.show', $draft->id),
            self::SECTION,
        );

        if ($left === 0) {
            return $item;
        }

        return $item->withIconStatus(IconStatus::Waiting, trans_choice('automation.draft.left', $left));
    }

    /**
     * What the draft does, once someone chose it.
     *
     * @return Option<string>
     */
    private function actionLabelOf(DraftDefinition $definition): Option
    {
        return $definition->actionKey()
            ->flatMap($this->actions->available(...))
            ->map(static fn (Action $action): string => $action->describe()->label);
    }

    /**
     * What the draft waits for; none while something of that is still to be filled in.
     *
     * @param  DraftDefinition  $definition
     * @param  list<string>  $gaps
     * @return Option<string>
     */
    private function waitsFor(DraftDefinition $definition, array $gaps): Option
    {
        if (array_any($gaps, str_starts_with(?, 'trigger.'))) {
            return new None();
        }

        $trigger = TriggerData::from($definition->trigger());
        $speakers = $trigger->said()->flatMap(static fn (SaidTriggerData $said): Option => $said->actorId);

        return new Some($trigger->listLabel($this->names->namesOf([...$speakers]), $this->triggers->labels()));
    }

    /**
     * The icon of what it waits for, or that of an automation while nobody chose it.
     */
    private function iconOf(DraftDefinition $definition): Icon
    {
        return Option::fromArraysValue($this->triggers->icons(), $definition->textOf('trigger.key'))
            ->filter(static fn (): bool => $definition->triggerType()->select(TriggerType::Event)->isDefined())
            ->orElse($definition->triggerType()->map(static fn (TriggerType $type): Icon => $type->icon()))
            ->getOrElse(Icon::Effort);
    }
}
