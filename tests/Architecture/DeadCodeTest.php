<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolFileScan;

final class DeadCodeTest extends TestCase
{
    public function test_artisan_frontend_routes_config_and_unreachable_listeners_are_found(): void
    {
        ToolFileScan::load('dead-code.php');
        $findings = deadCodeOf(base_path('tests/Fixtures/DeadCode'));

        $this->assertSame(['fixture:unused'], array_values($findings['artisan']));
        $this->assertArrayHasKey('App\\Commands\\UnusedTask\\UnusedTaskCommand', $findings['commands']);
        $this->assertArrayHasKey('App\\Listeners\\RecordUnusedTaskStart', $findings['classes']);
        $this->assertSame(['resources/js/shared/unused.ts'], $findings['frontend']);
        $this->assertSame(['fixture.nested.unused'], array_keys($findings['routes']));
        $this->assertSame(['fixture.unread'], array_keys($findings['config']));
        $this->assertSame(['App\\FixtureSettingCatalogue::$unreadSetting'], array_keys($findings['settings']));
    }
}
