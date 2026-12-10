<?php

declare(strict_types=1);

namespace Domain\Memory\Tests;

use Domain\Memory\MemoryDomain;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\TestCase as BaseTestCase;

/**
 * The base of every test of the Memory domain, so what all of them share has one place.
 */
abstract class TestCase extends BaseTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(MemoryDomain::class);
    }
}
