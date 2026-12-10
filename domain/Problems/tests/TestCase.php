<?php

declare(strict_types=1);

namespace Domain\Problems\Tests;

use Domain\Problems\ProblemsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase as BaseTestCase;

/**
 * The base of every test of the Problems domain, so what all of them share has one place.
 */
abstract class TestCase extends BaseTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ProblemsDomain::class);
    }
}
