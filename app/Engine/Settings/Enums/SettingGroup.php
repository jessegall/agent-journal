<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a setting changes: the section of the settings page it shows in, in the order the sections show, or the page of
 * the domain that declares it.
 */
#[TypeScript]
enum SettingGroup: string
{
    use ComparesSelf;
    case Agents = 'agents';
    case Instructions = 'instructions';
    case Updates = 'updates';
    case RequestLog = 'request-log';
    case Services = 'services';
    case Domain = 'domain';

    /**
     * The section's name as the user reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Agents => __('core.engine.settings.group.agents.label'),
            self::Instructions => __('core.engine.settings.group.instructions.label'),
            self::Updates => __('core.engine.settings.group.updates.label'),
            self::RequestLog => __('core.engine.settings.group.request_log.label'),
            self::Services => __('core.engine.settings.group.services.label'),
            self::Domain => __('core.engine.settings.group.domain.label'),
        };
    }

    /**
     * One line on what the section's settings change.
     */
    public function line(): string
    {
        return match ($this) {
            self::Agents => __('core.engine.settings.group.agents.line'),
            self::Instructions => __('core.engine.settings.group.instructions.line'),
            self::Updates => __('core.engine.settings.group.updates.line'),
            self::RequestLog => __('core.engine.settings.group.request_log.line'),
            self::Services => __('core.engine.settings.group.services.line'),
            self::Domain => __('core.engine.settings.group.domain.line'),
        };
    }
}
