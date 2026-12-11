<?php

declare(strict_types=1);

namespace Domain\Skills\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFormData;
use App\Http\Enums\StateTone;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Resources\SkillResource;

/**
 * Whether a skill is required of every agent, as its reader shows it, and the action that turns it the other way.
 */
enum SkillRequirement
{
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
            self::Required => 'Required',
            self::Optional => 'Optional',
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
            self::Required => 'Make optional',
            self::Optional => 'Make required',
        };
    }

    /**
     * The form of the action, posting the skill's other setting.
     */
    public function formFor(SkillResource $skill): CreationFormData
    {
        $isRequiredNext = $this === self::Optional;
        $url = ReaderActionAddress::of(UpdateSkillCommand::class, $skill->id, ['required' => (int) $isRequiredNext]);
        $title = "{$this->label()}: {$skill->name}";

        return CreationFormData::of('skills.required', $title, [], $this->label(), $url);
    }
}
