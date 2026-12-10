<?php

declare(strict_types=1);

namespace Domain\Questions\Tests;

use Domain\Questions\QuestionsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase as BaseTestCase;

/**
 * The base of every test of the Questions domain, so what all of them share has one place.
 */
abstract class TestCase extends BaseTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(QuestionsDomain::class);
    }
}
