<?php

declare(strict_types=1);

namespace App\Deprecated\Providers;

use App\Deprecated\Http\Pages\Resolvers\CurrentSettingsDataResolver;
use App\Deprecated\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Deprecated\Settings\Contracts\SettingsCatalogue as SettingsCatalogueContract;
use App\Deprecated\Settings\Contracts\SettingsSource as SettingsSourceContract;
use App\Deprecated\Settings\JournalSettings;
use App\Deprecated\Settings\JournalSettingsReader;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\Setting\SettingCommandFactory;
use App\Deprecated\Settings\Setting\SettingsCatalogue;
use App\Deprecated\Settings\SettingsSource;
use App\Engine\Reflection\Contracts\TypeReflector;
use Illuminate\Container\Container;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the settings services; access is refused to everyone unless another provider binds its own policy.
 *
 * @deprecated
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SettingCommandsContract::class, SettingCommandFactory::class);
        $this->app->singleton(SettingCodec::class);
        // Every owner's settings are read once per request or job; a change rebinds them (RefreshJournalSettings).
        $this->app->scoped(JournalSettings::class, self::journalSettings(...));
        $this->app->scoped(SettingsSource::class);
        $this->app->alias(SettingsSource::class, SettingsSourceContract::class);

        $this->app->bind(CurrentSettingsDataResolver::class, self::currentSettingsResolver(...));

        $this->app->scoped(SettingsCatalogueContract::class, SettingsCatalogue::class);
    }

    public function boot(): void {}

    /**
     * Every owner's settings, read from the database the first time one is asked for in the request or job, so a
     * class that only holds them, such as a domain's availability for core, reads nothing.
     */
    private static function journalSettings(Application $app): JournalSettings
    {
        return $app->make(TypeReflector::class)->of(JournalSettings::class)->newLazyGhost(
            static fn (JournalSettings $settings) => self::initializeJournalSettings($app, $settings),
        );
    }

    private static function initializeJournalSettings(Application $app, JournalSettings $settings): void
    {
        $sets = $app->make(JournalSettingsReader::class)->setsOfOwners();
        $settings->__construct($sets);
    }

    private static function currentSettingsResolver(): CurrentSettingsDataResolver
    {
        return CurrentSettingsDataResolver::forSettings(self::settings(...));
    }

    private static function settings(): SettingsSourceContract
    {
        return Container::getInstance()->make(SettingsSourceContract::class);
    }
}
