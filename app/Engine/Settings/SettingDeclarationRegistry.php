<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\Option;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Updates\UpdateFolder;

/**
 * Every setting the listed domains declare, by its key.
 */
final readonly class SettingDeclarationRegistry
{
    public function __construct(private DomainRegistry $domains) {}

    /**
     * The declaration of the setting, none when no domain declares it.
     *
     * @param  string  $key
     * @return Option<SettingDeclaration>
     */
    public function find(string $key): Option
    {
        $declaration = $this->all()[$key] ?? null;

        return Option::fromValue($declaration);
    }

    /**
     * Every declared setting, by key.
     *
     * @return array<string, SettingDeclaration>
     */
    public function all(): array
    {
        $perDomain = array_map(self::settingsOf(...), $this->domains->domains());

        $perDomain[] = self::engineSettings();

        $declarations = array_merge([], ...$perDomain);
        $keys = array_map(static fn (SettingDeclaration $declaration): string => $declaration->key, $declarations);

        return array_combine($keys, $declarations);
    }

    /**
     * The settings the engine's own parts read.
     *
     * @return list<SettingDeclaration>
     */
    private static function engineSettings(): array
    {
        return [
            SettingDeclaration::switch(
                UpdateFolder::AUTOMATIC,
                __('core.engine.settings.declaration_registry.engine_settings.update_automatically'),
                __('core.engine.settings.declaration_registry.engine_settings.update_description'),
                SettingGroup::System,
                false,
                true,
            ),
            SettingDeclaration::switch(
                UpdateFolder::CLEAR_BUILD_CACHE,
                __('core.engine.settings.declaration_registry.engine_settings.clear_build_cache'),
                __('core.engine.settings.declaration_registry.engine_settings.clear_build_cache_description'),
                SettingGroup::System,
                false,
                true,
            ),
        ];
    }

    /**
     * The settings one domain declares.
     *
     * @param  Domain  $domain
     * @return list<SettingDeclaration>
     */
    private static function settingsOf(Domain $domain): array
    {
        return $domain->settings();
    }
}
