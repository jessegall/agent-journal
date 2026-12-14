<?php

declare(strict_types=1);

namespace App\Engine\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Presence\Jobs\SetStaleActorsOffline;
use App\Engine\Publishing\Listeners\PublishChange;
use App\Engine\Settings\Enums\SettingType;
use PhpOption\Option;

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
            new SettingDeclaration(
                SetStaleActorsOffline::OFFLINE_AFTER_MINUTES,
                __('core.engine.settings.declaration_registry.engine_settings.label'),
                SettingType::Number,
                15,
            ),
            new SettingDeclaration(
                PublishChange::AUTOMATIC,
                __('core.engine.settings.declaration_registry.engine_settings.publish_automatically'),
                SettingType::Switch,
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
