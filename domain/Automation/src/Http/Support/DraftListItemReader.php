<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\QueryLimit;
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
use Domain\Automation\Support\DraftAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\AutomationTriggers;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the drafts a viewer may see, as the group on top of the list of automations.
 */
final readonly class DraftListItemReader
{
    /**
     * The key of the group.
     */
    public const string SECTION = 'drafts';

    public function __construct(
        private AutomationHomePages $homes,
        private DraftAccess $access,
        private AutomationDraftReader $reader,
        private DraftGapFinder $gaps,
        private ActionRegistry $actions,
        private AutomationTriggers $triggers,
        private ActorNameReader $names,
    ) {}

    /**
     * The drafts in the chats the viewer may read, or in the chosen one of them, the last changed first.
     *
     * @param  Actor  $viewer
     * @param  Option<string>  $chosen  the one place to show the drafts of
     * @return list<AutomationListItemData>
     */
    public function of(Actor $viewer, Option $chosen = new None()): array
    {
        return $this->itemsOf($viewer, $this->draftsFor($viewer, $chosen));
    }

    /**
     * The drafts themselves in the chats the viewer may read, or in the chosen one of them, the last changed first.
     *
     * @param  Actor  $viewer
     * @param  Option<string>  $chosen  the one place to give the drafts of
     * @return Collection<int, AutomationDraft>
     */
    public function draftsFor(Actor $viewer, Option $chosen = new None()): Collection
    {
        $places = $chosen
            ->map(static fn (string $place): array => [$place])
            ->getOrCall(static fn (): array => AutomationDraft::query()->distinct()->textsOf('place'));

        $visible = array_keys($this->homes->visiblePlaces($viewer, $places));

        return AutomationDraft::query()
            ->inAnyOf($visible)
            ->lastChangedFirst()
            ->limit(QueryLimit::RECORD_LIMIT)
            ->get();
    }

    /**
     * Each of the drafts as it stands in the list.
     *
     * @param  Actor  $viewer
     * @param  Collection<int, AutomationDraft>  $drafts
     * @return list<AutomationListItemData>
     */
    public function itemsOf(Actor $viewer, Collection $drafts): array
    {
        return $drafts->map($this->itemOf($viewer, ?))->values()->all();
    }

    /**
     * The draft with what is left of it.
     */
    private function itemOf(Actor $viewer, AutomationDraft $draft): AutomationListItemData
    {
        $definition = $draft->definition();
        $gaps = $this->gaps->in($definition, $draft->homeReference());
        $left = count($gaps);

        $name = __('automation.restricted');
        $when = new None();
        $what = new None();

        if ($this->access->mayReadDefinition($viewer, $definition)) {
            $name = $this->reader->shownName($definition);
            $when = $this->waitsFor($definition, $gaps);
            $what = $this->actionLabelOf($definition);
        }

        $item = AutomationListItemData::from([
            'key' => $draft->id,
            'label' => $name,
            'when' => $when,
            'what' => $what,
            'icon' => $this->iconOf($definition),
            'href' => route('automation_drafts.show', $draft->id),
            'section' => self::SECTION,
        ]);

        if ($left === 0) {
            return $item;
        }

        return $item->withIconStatus(IconStatus::Waiting, trans_choice('automation.draft.left', $left));
    }

    /**
     * What the draft does, once someone chose it.
     *
     * @param  DraftDefinition  $definition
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
        $speakers = $trigger->said()->flatMap(static fn (SaidTriggerData $words): Option => $words->actorId);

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
