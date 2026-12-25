<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing;
use Override;
use Tests\Architecture\Engine\ArchitectureAssertions;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Support\TimeLimits\TestAlarm;

/**
 * The base of an architecture test that checks the whole project: the application as it boots, on the engine and the
 * domains built on it, with no database.
 */
abstract class TestCase extends Testing\TestCase
{
    use ArchitectureAssertions;

    #[Override]
    public function createApplication(): Application
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The rules hold the facts of every file until the run ends, and looking for what to clear took a sixth of it.
        gc_disable();

        // A cold cache parses the whole project once; no time limit may cut that one walk off halfway.
        if (! CodeValidatorRegistry::hasWalked()) {
            TestAlarm::disarm();

            CodeValidatorRegistry::walk(array_map(base_path(...), self::changedFiles()));
        }
    }
}
