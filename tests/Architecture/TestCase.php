<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use Tests\Architecture\Engine\ArchitectureAssertions;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Deprecated\Support\TimeLimits\TestAlarm;
use Tests\Deprecated\TestCase as BaseTestCase;

/**
 * The base of an architecture test that checks the whole project, so it boots every installed domain: their commands,
 * policies, listeners and morph types are all part of what it judges.
 */
abstract class TestCase extends BaseTestCase
{
    use ArchitectureAssertions;

    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 2));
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
