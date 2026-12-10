<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Exceptions\SettingsOwnerUnknown;
use Tests\Deprecated\Support\CountsQueries;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Settings\UsesReviewsSettings;
use Tests\Deprecated\TestCase;

/**
 * The owner inspects one owner's settings from one record read: every group and setting in declaration order with
 * its type, constraints, default and stored value, invalid stored values marked so they can be reset, and nobody else
 * sees any of it.
 */
#[TestsMachinery(\App\Deprecated\Settings\Setting\SettingsCatalogue::class)]
final class SettingsCatalogueTest extends TestCase
{
    use CountsQueries;
    use RefreshHookDatabase;
    use UsesReviewsSettings;

    /**
     * Every installed domain, since this test reads the switches, pages and settings of the domains as a whole.
     */
    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 3));
    }

    /**
     * The reset runs through the bus, which commits for real, so this table is emptied around each test.
     */
    public function test_an_owner_that_registers_no_settings_is_unknown(): void
    {
        $this->expectException(SettingsOwnerUnknown::class);

        $this->catalogue('Nobody');
    }

    /**
     * @return array<string, mixed>
     */
    private function catalogue(string $owner): array
    {
        return $this->app->make(SettingsCatalogue::class)->owner($owner)->toArray();
    }
}
