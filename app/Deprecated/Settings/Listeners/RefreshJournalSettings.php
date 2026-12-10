<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Settings\Contracts\SettingsCatalogue as SettingsCatalogueContract;
use App\Deprecated\Settings\Contracts\SettingsSource as SettingsSourceContract;
use App\Deprecated\Settings\Events\SettingsChanged;
use App\Deprecated\Settings\JournalSettings;
use App\Deprecated\Settings\JournalSettingsReader;
use App\Deprecated\Settings\SettingsSource;
use Illuminate\Contracts\Foundation\Application;

/**
 * @deprecated
 */
#[InCommandTransaction]

/**
 * Binds a fresh JournalSettings once a setting changed, in the transaction that changed it, so every later read in
 * the same request or job sees the new values.
 */
final readonly class RefreshJournalSettings implements Listener
{
    public function __construct(private Application $app, private JournalSettingsReader $reader) {}

    public function handle(SettingsChanged $event): void
    {
        $this->app->instance(JournalSettings::class, $this->reader->read());
        $this->app->forgetInstance(SettingsSource::class);
        $this->app->forgetInstance(SettingsSourceContract::class);
        $this->app->forgetInstance(SettingsCatalogueContract::class);
    }
}
