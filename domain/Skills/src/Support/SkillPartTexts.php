<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Domains\ShippedText;
use App\Engine\Texts\MarkdownLineJoiner;
use App\Engine\Triggers\Contracts\TargetedTrigger;
use App\Engine\Triggers\Data\TriggerChipData;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;
use App\Engine\Triggers\TriggerConditionFactory;
use App\Engine\Triggers\TriggerRegistry;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Str;
use Override;

/**
 * The parts of a shipped skill as a user reads them.
 */
final readonly class SkillPartTexts implements ShippedPartTexts
{
    /**
     * What stands between the facts of a skill and its body.
     */
    private const string BODY_GAP = "\n---\n\n";

    public function __construct(private TriggerConditionFactory $conditions, private TriggerRegistry $triggers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownAs(string $part, string $value): string
    {
        return match ($part) {
            Skill::REQUIRED_PART => SkillRequirement::of($value === ShippedText::of(true))->stateLabel(),
            Skill::TRIGGERS_PART => $this->triggersOf($value),
            default => $this->textOf($value),
        };
    }

    /**
     * The conditions of the part, one on each line, as the words of their trigger and their values.
     */
    private function triggersOf(string $value): string
    {
        $rows = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        $conditions = array_map($this->conditions->saved(...), $rows);
        $labels = $this->triggers->labels();

        return implode("\n", array_map($this->lineOf(?, $labels), $conditions));
    }

    /**
     * The line of one condition.
     *
     * @param  TriggerConditionData  $condition
     * @param  array<string, string>  $labels  the words of each trigger by its key
     * @return string
     */
    private function lineOf(TriggerConditionData $condition, array $labels): string
    {
        return __('core.triggers.row', [
            'label' => $labels[$condition->key] ?? __('core.triggers.unavailable'),
            'values' => $this->valuesOf($condition),
        ]);
    }

    /**
     * The facts of the skill as they are, and its body with each paragraph on one line.
     */
    private function textOf(string $value): string
    {
        $facts = Str::before($value, self::BODY_GAP);
        $body = MarkdownLineJoiner::join(Str::after($value, self::BODY_GAP));

        return $facts.self::BODY_GAP.$body;
    }

    /**
     * The values of the condition as a user reads them; those of what it points at, where it points at something.
     */
    private function valuesOf(TriggerConditionData $condition): string
    {
        foreach ($this->triggers->find($condition->key) as $trigger) {
            if (! $trigger instanceof TargetedTrigger) {
                break;
            }

            $chips = $trigger->targetOf($condition)->map(static fn (TriggerTarget $target): array => $target->chips);
            $texts = array_map(static fn (TriggerChipData $chip): string => $chip->text, $chips->getOrElse([]));

            if ($texts === []) {
                return __('core.triggers.unavailable');
            }

            return implode(', ', $texts);
        }

        return implode(', ', [...$condition->summary()]);
    }
}
