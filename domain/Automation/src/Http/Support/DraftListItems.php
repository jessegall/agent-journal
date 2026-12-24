<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Data\AutomationListItemData;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGaps;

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
        $left = count($this->gaps->in($definition, $draft->homeReference()));
        $href = route('automation_drafts.show', $draft->id);

        $item = new AutomationListItemData(
            key: $draft->id,
            label: $isReadable ? $this->reader->shownName($definition) : __('automation.restricted'),
            line: $this->actionLabelOf($definition)->filter(static fn (): bool => $isReadable),
            icon: self::iconOf($definition),
            href: new Some($href),
            section: new Some(self::SECTION),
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
     * The icon of what it waits for, or that of an automation while nobody chose it.
     */
    private static function iconOf(DraftDefinition $definition): Icon
    {
        return $definition->triggerType()
            ->map(static fn (TriggerType $type): Icon => match ($type) {
                TriggerType::Time => Icon::Clock,
                TriggerType::Said => Icon::Speech,
                TriggerType::Event, TriggerType::Check => Icon::Effort,
            })
            ->getOrElse(Icon::Effort);
    }
}
