<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Settings\SettingDeclaration;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a setting changes: the section of the settings page it shows in, in the order the sections show, or the page of
 * the domain that declares it.
 */
#[TypeScript]
enum SettingGroup: string
{
    use ComparesSelf;
    case System = 'system';
    case Resources = 'resources';
    case Storage = 'storage';
    case Health = 'health';
    case SystemLog = 'system-log';
    case RequestLog = 'request-log';
    case Processes = 'processes';
    case Services = 'services';
    case Extensions = 'extensions';
    case Domain = 'domain';
    case DisposableAgents = 'disposable-agents';
    case Developer = 'developer';
    case Appearance = 'appearance';

    /**
     * Whether the setting shows in this group.
     */
    public function isGroupOf(SettingDeclaration $declaration): bool
    {
        return $declaration->group->is($this);
    }

    /**
     * The section's name as the user reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::System => __('core.engine.settings.group.system.label'),
            self::Resources => __('core.engine.settings.group.resources.label'),
            self::Storage => __('core.engine.settings.group.storage.label'),
            self::Health => __('core.engine.settings.group.health.label'),
            self::SystemLog => __('core.engine.settings.group.system_log.label'),
            self::RequestLog => __('core.engine.settings.group.request_log.label'),
            self::Processes => __('core.engine.settings.group.processes.label'),
            self::Services => __('core.engine.settings.group.services.label'),
            self::Extensions => __('core.engine.settings.group.extensions.label'),
            self::Domain => __('core.engine.settings.group.domain.label'),
            self::DisposableAgents => __('core.engine.settings.group.disposable_agents.label'),
            self::Developer => __('core.engine.settings.group.developer.label'),
            self::Appearance => __('core.engine.settings.group.appearance.label'),
        };
    }

    /**
     * One line on what the section's settings change.
     */
    public function line(): string
    {
        return match ($this) {
            self::System => __('core.engine.settings.group.system.line'),
            self::Resources => __('core.engine.settings.group.resources.line'),
            self::Storage => __('core.engine.settings.group.storage.line'),
            self::Health => __('core.engine.settings.group.health.line'),
            self::SystemLog => __('core.engine.settings.group.system_log.line'),
            self::RequestLog => __('core.engine.settings.group.request_log.line'),
            self::Processes => __('core.engine.settings.group.processes.line'),
            self::Services => __('core.engine.settings.group.services.line'),
            self::Extensions => __('core.engine.settings.group.extensions.line'),
            self::Domain => __('core.engine.settings.group.domain.line'),
            self::DisposableAgents => __('core.engine.settings.group.disposable_agents.line'),
            self::Developer => __('core.engine.settings.group.developer.line'),
            self::Appearance => __('core.engine.settings.group.appearance.line'),
        };
    }
}
