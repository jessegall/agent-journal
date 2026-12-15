<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a setting changes: the section of the settings page it shows in, in the order the sections show.
 */
#[TypeScript]
enum SettingGroup: string
{
    use ComparesSelf;
    case Agents = 'agents';
    case Memory = 'memory';
    case Skills = 'skills';
    case Instructions = 'instructions';
    case Storage = 'storage';
    case Updates = 'updates';
    case RequestLog = 'request-log';
    case Services = 'services';

    /**
     * The section's name as the user reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Agents => __('core.engine.settings.group.agents.label'),
            self::Memory => __('core.engine.settings.group.memory.label'),
            self::Skills => __('core.engine.settings.group.skills.label'),
            self::Instructions => __('core.engine.settings.group.instructions.label'),
            self::Storage => __('core.engine.settings.group.storage.label'),
            self::Updates => __('core.engine.settings.group.updates.label'),
            self::RequestLog => __('core.engine.settings.group.request_log.label'),
            self::Services => __('core.engine.settings.group.services.label'),
        };
    }

    /**
     * One line on what the section's settings change.
     */
    public function line(): string
    {
        return match ($this) {
            self::Agents => __('core.engine.settings.group.agents.line'),
            self::Memory => __('core.engine.settings.group.memory.line'),
            self::Skills => __('core.engine.settings.group.skills.line'),
            self::Instructions => __('core.engine.settings.group.instructions.line'),
            self::Storage => __('core.engine.settings.group.storage.line'),
            self::Updates => __('core.engine.settings.group.updates.line'),
            self::RequestLog => __('core.engine.settings.group.request_log.line'),
            self::Services => __('core.engine.settings.group.services.line'),
        };
    }
}
