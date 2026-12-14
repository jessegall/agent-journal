<?php

declare(strict_types=1);

namespace Domain\Skills\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\PageActionData;
use App\Http\Enums\StateTone;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;

/**
 * Whether a skill is required of every agent, as its reader shows it, and the action that turns it the other way.
 */
enum SkillRequirement
{
    use ComparesSelf;
    case Required;
    case Optional;

    /**
     * The toggle of a skill that is required or not.
     */
    public static function of(bool $isRequired): self
    {
        if ($isRequired) {
            return self::Required;
        }

        return self::Optional;
    }

    /**
     * The word the reader's state badge shows.
     */
    public function stateLabel(): string
    {
        return match ($this) {
            self::Required => __('skills.requirement.state_label.required'),
            self::Optional => __('skills.requirement.state_label.optional'),
        };
    }

    /**
     * The tone of the reader's state badge.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::Required => StateTone::Good,
            self::Optional => StateTone::Quiet,
        };
    }

    /**
     * The word on the action that turns the skill the other way.
     */
    public function label(): string
    {
        return match ($this) {
            self::Required => __('skills.requirement.label.make_optional'),
            self::Optional => __('skills.requirement.label.make_required'),
        };
    }

    /**
     * The action that turns the skill the other way, as a page offers it.
     */
    public function toPageAction(string $skillId): PageActionData
    {
        $isRequiredNext = $this === self::Optional;
        $values = ['required' => (int) $isRequiredNext];

        return PageActionData::ofCommand($this->label(), UpdateSkillCommand::class, $skillId, $values);
    }
}
