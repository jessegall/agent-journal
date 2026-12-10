<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Machinery\Seeding;

use App\Settings\Contracts\SettingsSource;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Setting\SettingRegistry;
use Domain\Reporting\Settings\ReporterConfiguration;
use Domain\Reporting\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A settings group the test journal switches off reads back off, shown on the reporter's group.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalSettingsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_settings_group_switched_off_reads_back_disabled(): void
    {
        $settings = $this->journal->owner()->service(ReporterConfiguration::class);
        $owner = $this->journal->service(SettingRegistry::class)->ownerOfDefinition($settings);

        $this->journal->switchGroupOff($owner, $settings->reporter);

        $group = $this->journal->service(SettingsSource::class)->group($settings->reporter);
        $this->assertInstanceOf(DisabledSettingsGroup::class, $group);
    }
}
