<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Architecture\Engine\ArchitectureAssertions;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Deprecated\Support\TimeLimits\TestAlarm;

/**
 * The base of an architecture test that checks the whole project: the application as it boots, on the engine and the
 * domains built on it, with no database.
 */
abstract class TestCase extends BaseTestCase
{
    use ArchitectureAssertions;

    public function createApplication(): Application
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /**
     * Walks every file of the project once for every architecture rule, the first time this process prepares an
     * architecture test, so no single rule pays for the walk.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // A cold cache parses the whole project once; no time limit may cut that one walk off halfway.
        if (! ArchitectureTester::hasWalked()) {
            TestAlarm::disarm();
            ArchitectureTester::walk();
        }
    }
}
