<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Data\UnavailableConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;
use App\Engine\Triggers\TriggerRegistry;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageReader;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\SkillActionsData;
use Domain\Skills\Dto\SavedTrigger;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Http\Data\SkillTriggerRowData;
use Domain\Skills\Http\Data\SkillTriggersData;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillReader;
use Domain\Skills\Support\SkillTriggerRows;
use Override;

/**
 * The triggers of the skill the address names.
 *
 * @implements PageReader<SkillTriggersData>
 */
final readonly class SkillTriggersReader implements PageReader
{
    public function __construct(
        private SkillRequest $request,
        private TriggerRegistry $triggers,
        private SkillTriggerRows $rows,
        private ShippedSkillReader $shipped,
        private ActorNameReader $names,
        private CurrentActor $viewer,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): SkillTriggersData
    {
        $skill = $this->request->record();
        $missing = $this->missingShippedRowsOf($skill);
        $isLocked = $skill->isRemoved();
        $original = $missing === [] ? [] : $this->shippedRowsOf($skill);

        return new SkillTriggersData(
            array_map($this->rowOf(...), $skill->savedTriggers()),
            array_map($this->rowOf(...), $this->rows->read($original)),
            $skill->trigger_version,
            $skill->is_required,
            Option::when(! $isLocked, static fn (): string => route('actions.run', [
                'command' => class_basename(UpdateSkillCommand::class),
                'target' => $skill->id,
            ], absolute: false)),
            Option::when(! $isLocked && $missing !== [], fn (): string => $this->restoreHrefOf($skill)),
            Option::when(
                in_array(Skill::TRIGGERS_PART, $skill->replacedParts(), true),
                static fn (): string => PageActionData::ofCommand(
                    __('core.frontend.words.undo'),
                    SkillActionsData::shippedCommands()->takeBack,
                    $skill->id,
                )->href->get(),
            ),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $place = RecordReference::to(Skill::class, $this->request->recordId());

        return [['broadcastName' => DataResolver::broadcastNameAt(SkillEvent::class, $place)]];
    }

    /**
     * The address that gives the skill the shipped triggers again, keeping the others.
     */
    private function restoreHrefOf(Skill $skill): string
    {
        $label = __('core.shipped.reset');

        return SkillActionsData::shippedCommands()->resetOf($skill->id, [Skill::TRIGGERS_PART], $label)->href->get();
    }

    /**
     * The shipped rows the skill no longer has as they were; none while its triggers stand as shipped.
     *
     * @param  Skill  $skill
     * @return list<array<string, mixed>>
     */
    private function missingShippedRowsOf(Skill $skill): array
    {
        if (! in_array(Skill::TRIGGERS_PART, $skill->changedParts(), true)) {
            return [];
        }

        return array_values(array_filter(
            $this->shippedRowsOf($skill),
            static fn (array $row): bool => ! in_array($row, $skill->triggers),
        ));
    }

    /**
     * The rows this version ships the skill with.
     *
     * @param  Skill  $skill
     * @return list<array<string, mixed>>
     */
    private function shippedRowsOf(Skill $skill): array
    {
        foreach ($this->shipped->of($skill) as $shipped) {
            return $shipped->triggers;
        }

        return [];
    }

    /**
     * The row of one saved trigger.
     */
    private function rowOf(SavedTrigger $saved): SkillTriggerRowData
    {
        $condition = $saved->condition;
        $isInstalled = ! $condition instanceof UnavailableConditionData;
        $chips = $isInstalled ? $this->chipsOf($condition) : new None();
        $label = $isInstalled ? $this->triggers->definitionOf($condition->key)->label : 'core.triggers.unavailable';
        $icon = $isInstalled ? $this->triggers->definitionOf($condition->key)->icon : Icon::Connections;

        return new SkillTriggerRowData(
            $condition->key,
            __($label),
            $icon,
            $chips->getOrElse([]),
            $saved->row,
            $saved->isBuiltIn,
            $chips->isDefined(),
            $saved->onlyFor->map($this->names->nameOrGone(...)),
        );
    }

    /**
     * The values as the row shows them; none when what they point at is gone, or the viewer may not see it.
     *
     * @param  TriggerConditionData  $condition
     * @return Option<list<TriggerChipData>>
     */
    private function chipsOf(TriggerConditionData $condition): Option
    {
        foreach ($this->triggers->find($condition->key) as $trigger) {
            if (! $trigger instanceof TargetedTrigger) {
                break;
            }

            if (! $trigger->isChoosableBy($this->viewer->actor(), $condition)) {
                return new None();
            }

            return $trigger->targetOf($condition)->map(static fn (TriggerTarget $target): array => $target->chips);
        }

        return new Some($condition->chips());
    }
}
