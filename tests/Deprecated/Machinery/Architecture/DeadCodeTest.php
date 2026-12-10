<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\DeadCode;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

final class DeadCodeTest extends TestCase
{
    #[TimeLimit(seconds: 45, reason: 'It reads PHP declarations and reaches them from production sources.')]
    public function test_no_class_is_dead(): void
    {
        $dead = DeadCode::of(base_path())['classes'];

        $this->assertNoResults($dead, 'Delete them all with php tools/refactor remove-dead-classes --apply: ');
    }

    public function test_artisan_frontend_routes_config_and_unreachable_listeners_are_found(): void
    {
        $findings = DeadCode::of(base_path('tests/Deprecated/Fixtures/DeadCode'));

        $this->assertSame(['fixture:unused'], array_values($findings['artisan']));
        $this->assertArrayHasKey('App\\Commands\\UnusedTask\\UnusedTaskCommand', $findings['commands']);
        $this->assertArrayHasKey('App\\Listeners\\RecordUnusedTaskStart', $findings['classes']);
        $this->assertSame(['resources/js/shared/unused.ts'], $findings['frontend']);
        $this->assertSame(['fixture.nested.unused'], array_keys($findings['routes']));
        $this->assertSame(['fixture.unread'], array_keys($findings['config']));
        $this->assertSame(['App\\FixtureSettingCatalogue::$unreadSetting'], array_keys($findings['settings']));
    }
}
