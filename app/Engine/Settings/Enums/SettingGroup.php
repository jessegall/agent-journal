<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a setting changes, the group it shows in on the settings page, in the order the groups show.
 */
#[TypeScript]
enum SettingGroup: string
{
    use ComparesSelf;
    case AgentsAtWork = 'agents_at_work';
    case Memory = 'memory';
    case InstructionsAndSkills = 'instructions_and_skills';
    case Storage = 'storage';
    case Updates = 'updates';

    /**
     * The group's name as the user reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::AgentsAtWork => __('core.engine.settings.group.agents_at_work.label'),
            self::Memory => __('core.engine.settings.group.memory.label'),
            self::InstructionsAndSkills => __('core.engine.settings.group.instructions_and_skills.label'),
            self::Storage => __('core.engine.settings.group.storage.label'),
            self::Updates => __('core.engine.settings.group.updates.label'),
        };
    }

    /**
     * One line on what the group's settings change.
     */
    public function line(): string
    {
        return match ($this) {
            self::AgentsAtWork => __('core.engine.settings.group.agents_at_work.line'),
            self::Memory => __('core.engine.settings.group.memory.line'),
            self::InstructionsAndSkills => __('core.engine.settings.group.instructions_and_skills.line'),
            self::Storage => __('core.engine.settings.group.storage.line'),
            self::Updates => __('core.engine.settings.group.updates.line'),
        };
    }
}
