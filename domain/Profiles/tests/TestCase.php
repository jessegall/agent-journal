<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests;

use Domain\Profiles\ProfilesDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\TestCase as JournalTestCase;

/** A test of profiles with the language they run. */
abstract class TestCase extends JournalTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ProfilesDomain::class);
    }
}
